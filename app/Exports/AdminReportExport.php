<?php

namespace App\Exports;

use App\Exports\Sheets\OverviewSheet;
use App\Exports\Sheets\SupervisorWorkloadSheet;
use App\Exports\Sheets\StudentStatusSheet;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class AdminReportExport implements WithMultipleSheets
{
    public function __construct(public ?string $from, public ?string $to) {}

    public function sheets(): array
    {
        return [
            new OverviewSheet($this->from, $this->to),
            new SupervisorWorkloadSheet(),
            new StudentStatusSheet(),
        ];
    }
}