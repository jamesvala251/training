<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0b1f3a; }
        h1 { font-size: 22px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 0; border-bottom: 1px solid #e4e9f2; }
    </style>
</head>
<body>
    <h1>Tech Inclusive</h1>
    <p>Payment receipt {{ $payment->receipt_no }}</p>
    <table>
        <tr><td>Student</td><td>{{ $payment->user->name }}</td></tr>
        <tr><td>Program</td><td>{{ $payment->program->title }}</td></tr>
        <tr><td>Fee</td><td>INR {{ number_format($payment->fee, 2) }}</td></tr>
        <tr><td>Discount</td><td>INR {{ number_format($payment->discount, 2) }}</td></tr>
        <tr><td>Paid</td><td>INR {{ number_format($payment->amount, 2) }}</td></tr>
        <tr><td>Order</td><td>{{ $payment->razorpay_order_id }}</td></tr>
        <tr><td>Payment</td><td>{{ $payment->razorpay_payment_id }}</td></tr>
        <tr><td>Status</td><td>{{ $payment->status }}</td></tr>
        <tr><td>Date</td><td>{{ $payment->updated_at->timezone('Asia/Kolkata')->format('d M Y H:i') }}</td></tr>
    </table>
</body>
</html>
