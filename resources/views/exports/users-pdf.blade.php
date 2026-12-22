<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>DigiGrow Users Export</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        h1 { font-size: 15px; margin: 0 0 4px; }
        p { margin: 0 0 10px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
        th { background: #f2f2f2; font-weight: bold; }
    </style>
</head>
<body>
    <h1>DigiGrow Member Directory</h1>
    <p>Generated: {{ $generatedAt }} · Total Records: {{ $users->count() }}</p>
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Name</th>
                <th>User ID</th>
                <th>Sponsor Name</th>
                <th>Sponsor ID</th>
                <th>Contact</th>
                <th>Email</th>
                <th>E-Wallet</th>
                <th>Level Income</th>
                <th>Rewards</th>
                <th>Reg. Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach($users as $i => $u)
                <tr>
                    <td>{{ $users->count() - $i }}</td>
                    <td>{{ $u->user_name }}</td>
                    <td>{{ $u->user_id }}</td>
                    <td>{{ $u->sponsor_name ?? '-' }}</td>
                    <td>{{ $u->sponsor_id ?? '-' }}</td>
                    <td>{{ $u->contact }}</td>
                    <td>{{ $u->email }}</td>
                    <td>Rs. {{ number_format((float)$u->ewallet_balance, 2) }}</td>
                    <td>Rs. {{ number_format((float)$u->level_income_total, 2) }}</td>
                    <td>Rs. {{ number_format((float)$u->rewards_total, 2) }}</td>
                    <td>{{ $u->registration_date?->format('Y-m-d') ?? '-' }}</td>
                    <td>{{ $u->status }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
