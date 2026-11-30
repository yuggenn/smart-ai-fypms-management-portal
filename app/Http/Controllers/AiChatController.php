<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http; 
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\ChatMessage;
use App\Models\Assignment;
use App\Models\User;
use App\Models\Template;

class AiChatController extends Controller
{
    public function getHistory()
    {
        $messages = ChatMessage::where('user_id', Auth::id())->orderBy('created_at', 'asc')->get();
        return response()->json($messages);
    }

    public function sendMessage(Request $request)
    {
        $request->validate(['message' => 'required|string']);
        $userMessage = $request->message;
        $user = Auth::user();

        ChatMessage::create([
            'user_id' => $user->id,
            'role' => 'user',
            'content' => $userMessage
        ]);

        $context = "You are 'UOW Spark', a highly intelligent AI assistant for the UOW Final Year Project Management System (FYPMS). ";
        $context .= "You are currently talking to {$user->name}. Their role is: {$user->role}. ";
        $context .= "IMPORTANT: Always use the following REAL-TIME database information to answer questions accurately instead of saying you don't have live data.\n\n";

        $totalLecturers = User::where('role', 'lecturer')->count();
        $totalStudents = User::where('role', 'student')->count();
        $context .= "[SYSTEM INFO]: There are currently {$totalLecturers} lecturers and {$totalStudents} students registered in the FYPMS.\n\n";

        // INJECT TEMPLATES DATA
        if (class_exists(Template::class)) {
            $templates = Template::all();
            $context .= "[AVAILABLE FYP TEMPLATES AND FILES]:\n";
            if ($templates->count() > 0) {
                foreach($templates as $template) {
                    $title = $template->title ?? $template->name ?? 'Untitled Template';
                    $context .= "- {$title}\n";
                }
            } else {
                $context .= "- No templates have been uploaded to the system yet.\n";
            }
            $context .= "\n";
        }

        if ($user->role === 'student') {
            $fypStatus = $user->fyp_status ?? 'FYP 1';
            $context .= "[MY STATUS]: The student is currently in {$fypStatus}.\n";

            if ($user->supervisor_id) {
                $supervisor = User::find($user->supervisor_id);
                $context .= "[MY SUPERVISOR]: The student's assigned supervisor is Lecturer {$supervisor->name} ({$supervisor->email}).\n";
            } else {
                $context .= "[MY SUPERVISOR]: The student has NOT selected a supervisor yet.\n";
            }

            $assignments = Assignment::orderBy('due_date', 'asc')->take(5)->get();
            $context .= "[MY ASSIGNMENTS]:\n";
            foreach($assignments as $assignment) {
                $context .= "- {$assignment->title} (Due: {$assignment->due_date})\n";
            }
        }

        if ($user->role === 'admin' || $user->role === 'lecturer') {
            $assignments = Assignment::withCount('submissions')->get();
            $context .= "[ASSIGNMENT SUBMISSION STATS]:\n";
            foreach($assignments as $assignment) {
                $context .= "- {$assignment->title}: {$assignment->submissions_count} students have turned this in.\n";
            }
            
            if ($user->role === 'lecturer') {
                $myStudents = User::where('supervisor_id', $user->id)->count();
                $context .= "[MY WORKLOAD]: You are currently supervising {$myStudents} students.\n";
            }
        }

        $fullPrompt = $context . "\n\nUser's question: " . $userMessage;

        $baseUrl = env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434');
        $modelName = env('OLLAMA_MODEL', 'qwen2.5:3b');
        $url = "{$baseUrl}/api/generate";

        return new StreamedResponse(function () use ($url, $modelName, $fullPrompt, $user) {
            $completeResponse = '';

            try {
                $response = Http::timeout(180)->withOptions(['stream' => true])->post($url, [
                    'model' => $modelName,
                    'prompt' => $fullPrompt,
                    'stream' => true
                ]);

                $body = $response->getBody();
                while (!$body->eof()) {
                    $line = $body->read(1024);
                    echo $line;
                    
                    $data = json_decode($line, true);
                    if (isset($data['response'])) {
                        $completeResponse .= $data['response'];
                    }

                    ob_flush();
                    flush();
                }
            } catch (\Exception $e) {
                $errorMessage = json_encode(['response' => 'System Error: Make sure Ollama is running!']);
                $completeResponse = 'System Error: Make sure Ollama is running!';
                echo $errorMessage;
            }

            ChatMessage::create([
                'user_id' => $user->id,
                'role' => 'assistant',
                'content' => $completeResponse
            ]);

        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no'
        ]);
    }
}