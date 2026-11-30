<table>
    <tr><td colspan="2"><b>FYPMS Report Overview</b></td></tr>
    <tr><td>From</td><td>{{ $from ?: 'Any' }}</td></tr>
    <tr><td>To</td><td>{{ $to ?: 'Any' }}</td></tr>
    <tr><td colspan="2"></td></tr>
    <tr><td>Total Proposals</td><td>{{ $totalProposals }}</td></tr>
    <tr><td>Pending</td><td>{{ $pendingCount }}</td></tr>
    <tr><td>Approved</td><td>{{ $approvedCount }}</td></tr>
    <tr><td>Rejected</td><td>{{ $rejectedCount }}</td></tr>
</table>