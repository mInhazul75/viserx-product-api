<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937;">
    <h1 style="font-size: 20px;">{{ $heading }}</h1>
    <table cellpadding="8" style="border-collapse: collapse;">
        <tr><th align="left">ID</th><td>{{ $product->id }}</td></tr>
        <tr><th align="left">Name</th><td>{{ $product->name }}</td></tr>
        <tr><th align="left">Description</th><td>{{ $product->description ?? 'Not provided' }}</td></tr>
        <tr><th align="left">Price</th><td>{{ $product->price }}</td></tr>
        <tr><th align="left">Category</th><td>{{ $product->categoryName }}</td></tr>
        <tr><th align="left">Date</th><td>{{ $product->occurredAt }} {{ config('app.timezone') }}</td></tr>
    </table>
</body>
</html>
