<h2>Rapport des ventes</h2>

<table width="100%" border="1" cellspacing="0">
    <thead>
    <tr>
        <th>ID</th>
        <th>Client</th>
        <th>Total</th>
        <th>Payé</th>
        <th>Statut</th>
        <th>Date</th>
    </tr>
    </thead>
    <tbody>
    @foreach($sales as $sale)
        <tr>
            <td>{{ $sale->id }}</td>
            <td>{{ $sale->customer_name }}</td>
            <td>{{ $sale->total_amount }}</td>
            <td>{{ $sale->paid_amount }}</td>
            <td>{{ $sale->status }}</td>
            <td>{{ $sale->sold_at }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
