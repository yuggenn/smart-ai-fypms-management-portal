<?php

namespace App\Exports\Sheets;

use App\Models\Proposal;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithTitle;

class OverviewSheet implements FromView, WithTitle
{
    public function __construct(public ?string $from, public ?string $to) {}

    public function title(): string { return 'Overview'; }

    public function view(): View
    {
        $proposalQuery = Proposal::query();
        if ($this->from) $proposalQuery->whereDate('created_at', '>=', $this->from);
        if ($this->to)   $proposalQuery->whereDate('created_at', '<=', $this->to);

        return view('admin.reports.excel.overview', [
            'from' => $this->from,
            'to' => $this->to,
            'totalProposals' => (clone $proposalQuery)->count(),
            'pendingCount'   => (clone $proposalQuery)->where('status','pending')->count(),
            'approvedCount'  => (clone $proposalQuery)->where('status','approved')->count(),
            'rejectedCount'  => (clone $proposalQuery)->where('status','rejected')->count(),
        ]);
    }
}