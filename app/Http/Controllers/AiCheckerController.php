<?php

namespace App\Http\Controllers;

use App\Models\AiCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PhpOffice\PhpWord\IOFactory;
use Smalot\PdfParser\Parser;

class AiCheckerController extends Controller
{
    private function ensureStudent(): void
    {
        if (!auth()->check() || auth()->user()->role !== 'student') abort(403);
    }

    public function index()
    {
        $this->ensureStudent();

        $recent = AiCheck::where('student_id', auth()->id())
            ->latest()
            ->take(10)
            ->get();

        return view('student.ai-checker.index', compact('recent'));
    }

    /**
     * Analyze pasted text
     */
    public function analyzeText(Request $request)
    {
        $this->ensureStudent();

        $data = $request->validate([
            'problem_statement' => ['required', 'string', 'max:5000'],
            'mode' => ['nullable', 'in:problem,grammar,objectives,methodology,title'],
        ]);

        $mode = $data['mode'] ?? 'problem';
        $inputText = trim($data['problem_statement']);

        return $this->runAiAndSave($inputText, $mode);
    }

    /**
     * Analyze uploaded file (DOCX / PDF / TXT)
     */
    public function analyzeFile(Request $request)
    {
        $this->ensureStudent();

        $data = $request->validate([
            'proposal_file' => ['required', 'file', 'max:10240', 'mimes:pdf,docx,txt'], // 10MB
            'mode' => ['nullable', 'in:problem,grammar,objectives,methodology,title'],
        ]);

        $mode = $data['mode'] ?? 'problem';
        $file = $request->file('proposal_file');
        $ext = strtolower($file->getClientOriginalExtension());

        $text = $this->extractTextFromFile($file->getRealPath(), $ext);

        $text = trim($text);

        // IMPORTANT: limit text so Ollama doesn't crash GPU
        $text = mb_substr($text, 0, 3500);

        if (mb_strlen($text) < 80) {
            return back()->with('error', 'Extracted text too short. If PDF is scanned image, it has no selectable text.');
        }

        return $this->runAiAndSave($text, $mode);
    }

    /**
     * Extract text helper
     */
    private function extractTextFromFile(string $path, string $ext): string
    {
        if ($ext === 'txt') {
            return file_get_contents($path) ?: '';
        }

        if ($ext === 'docx') {
            $phpWord = IOFactory::load($path);
            $out = '';

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    if (method_exists($element, 'getText')) {
                        $out .= $element->getText() . "\n";
                    }
                }
            }
            return $out;
        }

        if ($ext === 'pdf') {
            $parser = new Parser();
            $pdf = $parser->parseFile($path);
            return $pdf->getText() ?? '';
        }

        return '';
    }

    /**
     * Call Ollama + store into ai_checks
     */
    private function runAiAndSave(string $inputText, string $mode)
    {
        // prevent PHP timeout for this request
        @set_time_limit((int) config('services.ollama.timeout', 180));

        $baseUrl = rtrim(config('services.ollama.base_url'), '/');
        $model   = config('services.ollama.model');
        $timeout = (int) config('services.ollama.timeout', 180);

        $systemBase = "You are an academic writing assistant for Final Year Project proposals.
Return feedback in a clear student-friendly format.
Do NOT mention that you are an AI model.";

        $modeInstructions = match ($mode) {
            'grammar' => "Focus on grammar, clarity, sentence structure. Output:
1) Issues (bullets)
2) Corrected version (rewrite)",
            'objectives' => "Generate:
1) Suggested objectives (3-6 bullets)
2) In-scope (bullets)
3) Out-of-scope (bullets)",
            'methodology' => "Generate a realistic methodology:
1) Steps (numbered)
2) Tools/tech stack suggestion
3) Risks & mitigation (bullets)",
            'title' => "Generate 5 improved titles + short reason for each.",
            default => "Analyze the PROBLEM STATEMENT and output:
1) Score (0-10) for clarity
2) What's missing (bullets)
3) Improved version (rewrite 2-4 sentences)
4) Suggestions (bullets)",
        };

        $system = $systemBase . "\n\n" . $modeInstructions;

        try {
            $res = Http::timeout($timeout)
                ->connectTimeout(15)
                ->retry(1, 800)
                ->post($baseUrl . '/api/generate', [
                    'model' => $model,
                    'prompt' => "Student text:\n" . $inputText,
                    'system' => $system,
                    'stream' => false,
                    'options' => [
                        'temperature' => 0.3,
                        'num_predict' => 220,
                    ],
                ]);

            if (!$res->successful()) {
                return back()->with('error', 'Ollama error: ' . $res->status() . ' ' . $res->body());
            }

            $json = $res->json();
            $text = $json['response'] ?? null;

            if (!$text) {
                return back()->with('error', 'No response returned from Ollama.');
            }

            AiCheck::create([
                'student_id' => auth()->id(),
                'input_text' => $inputText,
                'result_json' => [
                    'mode' => $mode,
                    'response' => $text,
                    'raw' => $json,
                ],
                'provider' => 'ollama',
                'model' => $model,
            ]);

            return redirect()->route('student.ai.index')
                ->with('success', 'Analysis complete.')
                ->with('ai_result', $text);

        } catch (\Throwable $e) {
            return back()->with('error', 'AI request failed: ' . $e->getMessage());
        }
    }
}