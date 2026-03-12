<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <title>Facture</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        .header { display:flex; justify-content:space-between; margin-bottom:12px; }
        table { width:100%; border-collapse: collapse; margin-top:10px; }
        th, td { border:1px solid #333; padding:6px; }
        th { background:#f2f2f2; }
        .right { text-align:right; }
    </style>
</head>
<body>
<div class="header">
    <div>
        <h2>BUMSTORE</h2>
        <div>Facture: <strong>{{ $sale->invoice_number ?? 'DRAFT' }}</strong></div>
        <div>Date: {{ optional($sale->sold_at)->format('Y-m-d H:i') }}</div>
        <div>Point de vente: {{ $sale->pointOfSale?->name ?? '-' }}</div>
        <div>Vendeur: {{ $sale->seller?->name ?? '-' }}</div>
    </div>
    <div>
        <h3>Client</h3>
        <div>{{ $sale->customer_name ?? 'Client passager' }}</div>
    </div>
</div>

<table>
    <thead>
    <tr>
        <th>Produit</th>
        <th>Unité</th>
        <th class="right">Qté</th>
        <th class="right">PU ({{ $sale->currency?->code }})</th>
        <th class="right">Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach($sale->items as $it)
        <tr>
            <td>{{ $it->product?->name }}</td>
            <td>{{ $it->unit?->symbol }}</td>
            <td class="right">{{ $it->qty }}</td>
            <td class="right">{{ number_format($it->unit_price, 2) }}</td>
            <td class="right">{{ number_format($it->line_total, 2) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table style="width:40%; margin-left:auto;">
    <tr><th>Total</th><td class="right">{{ number_format($sale->total_amount,2) }}</td></tr>
    <tr><th>Payé</th><td class="right">{{ number_format($sale->paid_amount,2) }}</td></tr>
    <tr><th>Reste</th><td class="right">{{ number_format(max(0,$sale->total_amount-$sale->paid_amount),2) }}</td></tr>
</table>
</body>
</html>
