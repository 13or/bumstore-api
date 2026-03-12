<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Journal Comptable</title>
    <style>
        body { font-family: DejaVu Sans; font-size: 11px; }
        table { width:100%; border-collapse: collapse; }
        th, td { border:1px solid #333; padding:4px; }
        th { background:#f2f2f2; }
        .right { text-align:right; }
    </style>
</head>
<body>

<h2>Journal Comptable</h2>

<table>
    <thead>
    <tr>
        <th>Date</th>
        <th>Référence</th>
        <th>Compte</th>
        <th>Libellé</th>
        <th>Débit</th>
        <th>Crédit</th>
        <th>Devise</th>
    </tr>
    </thead>
    <tbody>
    @foreach($entries as $entry)
        @foreach($entry->lines as $line)
            <tr>
                <td>{{ $entry->entry_date }}</td>
                <td>{{ $entry->reference }}</td>
                <td>{{ $line->account->code }}</td>
                <td>{{ $line->account->name }}</td>
                <td class="right">{{ number_format($line->debit,2) }}</td>
                <td class="right">{{ number_format($line->credit,2) }}</td>
                <td>{{ $entry->currency->code }}</td>
            </tr>
        @endforeach
    @endforeach
    </tbody>
</table>

</body>
</html>
