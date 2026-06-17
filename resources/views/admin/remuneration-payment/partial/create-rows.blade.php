@php
    $cost = \App\Models\AdditionalCost::first();
    $qty = $orders->count();
    $qtyCommission = $qty * $cost->management_cost;
    $amount = $orders->sum(function ($order) {
        return $order->sub_total - $order->discount;
    });
    $amountCommission = ($cost->management_cost_percentage / 100) * $amount;
@endphp
<div class="row g-3">
    <div class="col-md-3 col-sm-6">
        <label for="order_qty" class="form-label"><b>Order Qty <span class="text-danger">*</span></b></label>
        <input type="number" class="form-control" id="order_qty" name="order_qty" step="any"
            value="{{ $orders->count() }}" placeholder="Order Qty" readonly required>
    </div>
    <div class="col-md-3 col-sm-6">
        <label for="qty_commission" class="form-label"><b>Qty Commission <span class="text-danger">*</span></b></label>
        <input type="number" class="form-control" id="qty_commission" name="qty_commission" step="any"
            value="{{ $qtyCommission }}" placeholder="Qty Commission" readonly required>
    </div>
    <div class="col-md-3 col-sm-6">
        <label for="order_amount" class="form-label"><b>Order Amount <span class="text-danger">*</span></b></label>
        <input type="number" class="form-control" id="order_amount" name="order_amount" step="any"
            value="{{ $amount }}" placeholder="Order Amount" readonly required>
    </div>
    <div class="col-md-3 col-sm-6">
        <label for="amount_commission" class="form-label"><b>Amount Commission <span
                    class="text-danger">*</span></b></label>
        <input type="number" class="form-control" id="amount_commission" name="amount_commission" step="any"
            value="{{ $amountCommission }}" placeholder="Amount Commission" readonly required>
    </div>
    <div class="col-md-3 col-sm-6">
        <label for="total_commission" class="form-label"><b>Total Commission <span
                    class="text-danger">*</span></b></label>
        <input type="number" class="form-control" id="total_commission" name="total_commission" step="any"
            value="{{ $qtyCommission + $amountCommission }}" placeholder="Total Commission" readonly required>
    </div>
    <input type="hidden" name="order_ids" value="{{ $orders->pluck('id')->join(',') }}">
</div>
