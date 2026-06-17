@extends('layouts.admin.edit_app')

@section('content')
    <div class="row g-3">
        <div class="{{ $data->sales_type == 'cash' ? 'col-md-2' : 'col-md-3' }} col-sm-6" id="saleType_area">
            <label for="sales_type" class="form-label"><b>Sales Type <span class="text-danger">*</span></b></label>
            <select name="sales_type" id="sales_type" class="select form-select" data-placeholder="Sales Type" required>
                <option value="credit" {{ $data->sales_type == 'credit' ? 'selected' : '' }}>Credit</option>
                <option value="cash" {{ $data->sales_type == 'cash' ? 'selected' : '' }}>Cash</option>
            </select>
        </div>
        <div class="col-md-2 col-sm-6" id="accounts_area"
            style="display: {{ $data->sales_type == 'cash' ? 'block' : 'none' }};">
            <label for="coa_setup_id" class="form-label"><b>Cash Account <span class="text-danger">*</span></b></label>
            <select name="coa_setup_id" id="coa_setup_id" class="select form-select" data-placeholder="Select Cash Account"
                {{ $data->sales_type == 'cash' ? 'required' : '' }}>
                <option value="">Select Cash Account</option>
                @foreach ($cash_heads as $item)
                    <option value="{{ $item->id }}" {{ $data->coa_setup_id == $item->id ? 'selected' : '' }}>
                        {{ $item->head_name . ' - ' . $item->head_code }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="{{ $data->sales_type == 'cash' ? 'col-md-2' : 'col-md-3' }}  col-sm-6" id="date_area">
            <label for="date" class="form-label"><b>Date <span class="text-danger">*</span></b></label>
            <input type="text" class="form-control date_picker" id="date" name="date"
                value="{{ date('d-m-Y', strtotime(old('date', $data->date))) }}" placeholder="Invoice Date" required>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="store_id" class="form-label"><b>Store <span class="text-danger">*</span></b></label>
            <select name="store_id" id="store_id" class="select form-select" data-placeholder="Select Store" required>
                @foreach ($stores as $store)
                    <option value="{{ $store->id }}"
                        {{ old('store_id', $data->store_id) == $store->id ? 'selected' : '' }}>
                        {{ $store->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="client_id" class="form-label"><b>Client Name <span class="text-danger">*</span></b></label>
            <select name="client_id" id="client_id" class="select form-select" data-placeholder="Select Client" required>
                <option value=""></option>
                @foreach ($clients as $client)
                    <option value="{{ $client->id }}"
                        {{ old('client_id', $data->client_id) == $client->id ? 'selected' : '' }}>
                        {{ $client->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="staff_id" class="form-label"><b>Staff <span class="text-danger">*</span></b></label>
            <select name="staff_id" id="staff_id" class="select form-select" data-placeholder="Select Staff" required>
                <option value=""></option>
                @foreach ($staffs as $staff)
                    <option value="{{ $staff->id }}"
                        {{ old('staff_id', $data->staff_id) == $staff->id ? 'selected' : '' }}>
                        {{ $staff->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="product_id" class="form-label"><b>Products</b></label>
            <select id="product_id" class="select form-select" data-placeholder="Select Product">
                <option value="">Select Product</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}">{{ $product->name }} - {{ $product->code }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 col-sm-6">
            <label for="quantity" class="form-label"><b>Quantity</b></label>
            <input type="number" class="form-control" id="quantity" name="quantity" step="any" placeholder="Quantity">
        </div>
        <div class="col-md-2 col-sm-6">
            <label for="stock" class="form-label"><b>Stock</b></label>
            <input type="number" class="form-control" id="stock" name="stock" placeholder="Stock" step="any"
                readonly value="0">
        </div>
        <div class="col-md-2 col-sm-6">
            <label for="credit_limit" class="form-label"><b>Credit Limit</b></label>
            <input type="number" class="form-control" id="credit_limit" name="credit_limit" placeholder="Credit Limit"
                readonly value="{{ $balance }}">
        </div>
        <div class="col-12 text-end">
            <button type="button" class="btn btn-sm btn-primary" id="add_item">Add Product</button>
        </div>
        <div class="col-12">
            <div class="table-responsive">
                <table class="table table-bordered table-striped target-table align-middle mb-0">
                    <thead class="bg-primary border-primary text-white">
                        <tr>
                            <th class="text-center" width="30">SL#</th>
                            <th class="text-nowrap">Product name</th>
                            <th>Rate</th>
                            <th>Qty</th>
                            <th width="200">Unit</th>
                            <th width="200">Amount</th>
                            <th class="text-center" width="50"><i class="far fa-trash-alt"></i></th>
                        </tr>
                    </thead>
                    <tbody id="tbody">
                        @foreach ($data->list as $key => $item)
                            <tr>
                                <td class="text-center" width="30"><b class="serial">{{ $key + 1 }}</b>
                                    <input type="hidden" name="product_id[]" class="product_id{{ $item->product_id }}"
                                        value="{{ $item->product_id }}">
                                </td>
                                <td>{{ $item->product->name }}</td>
                                <td>
                                    <input type="number" style="min-width: 100px;" class="form-control rate"
                                        placeholder="Rate" name="rate[]" value="{{ $item->rate }}" step="any">
                                </td>
                                <td>
                                    <input type="number" style="min-width: 100px;" class="form-control qty"
                                        placeholder="Quantity" name="qty[]" value="{{ $item->qty }}" step="any">
                                </td>
                                <td>
                                    <input type="text" style="min-width: 100px;" class="form-control unit"
                                        placeholder="Unit" readonly value="{{ $item->product->attribute->name ?? '' }}">
                                </td>
                                <td>
                                    <input type="number" style="min-width: 100px;" class="form-control amount"
                                        placeholder="Amount" name="amount[]" readonly value="{{ $item->amount }}">
                                </td>
                                <td class="text-center">
                                    <button type="button"
                                        class="btn btn-xs btn-outline-danger remove_item mnw-auto px-2"><i
                                            class="far fa-trash-alt"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-primary text-white align-top border-primary">
                        <tr>
                            <td class="px-3" colspan="3">
                                <div class="form-check mb-2 pt-2">
                                    <input class="form-check-input" type="radio" name="discount_type" id="fixed"
                                        checked value="fixed">
                                    <label class="form-check-label" for="fixed">
                                        <b>Fix Discount</b>
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="radio" name="discount_type" id="percentage"
                                        value="percentage">
                                    <label class="form-check-label" for="percentage">
                                        <b>Discount (%)</b>
                                    </label>
                                </div>
                                <input type="number" max="100" min="1" id="percentage_input"
                                    class="form-control mt-2" placeholder="Discount Percentage"
                                    style="display: none; max-width: 250px;">
                            </td>
                            <td colspan="2">
                                <input type="hidden" name="total_price" id="total_price" value="0">
                                <div class="input-group align-items-center flex-nowrap justify-content-end text-end"
                                    style="height: 32px;">
                                    <b style="width: 100px;">Total</b>
                                </div>
                                <div class="input-group align-items-center flex-nowrap justify-content-end text-end"
                                    style="height: 32px;">
                                    <b style="width: 100px;">Discount</b>
                                </div>
                                <div class="input-group align-items-center flex-nowrap justify-content-end text-end"
                                    style="height: 32px;">
                                    <b style="width: 100px;">Net Payable</b>
                                </div>
                            </td>
                            <td colspan="2">
                                <input type="hidden" name="total_price" id="total_price" value="0">
                                <div class="input-group align-items-center flex-nowrap mb-2">
                                    <input type="number" id="total_amount" name="total_amount" class="form-control"
                                        readonly placeholder="Total Cost" value="{{ $data->total_amount }}">
                                    <b class="text-center" style="width: 40px;">TK.</b>
                                </div>
                                <div class="input-group align-items-center flex-nowrap mb-2">
                                    <input type="number" id="discount" name="discount" class="form-control"
                                        placeholder="Discount" value="{{ $data->discount }}">
                                    <b class="text-center" style="width: 40px;">TK.</b>
                                </div>
                                <div class="input-group align-items-center flex-nowrap">
                                    <input type="number" id="net_payable" name="net_payable" class="form-control"
                                        readonly placeholder="net Payable"
                                        value="{{ $data->total_amount - $data->discount }}">
                                    <b class="text-center" style="width: 40px;">TK.</b>
                                </div>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <div class="text-end text-primary">
                <div id="limit_crosed" class="mt-2" style="display: none; font-size: 16px;">This bill has exceeded its
                    due limit</div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(function() {
            // --- Cached selectors ---
            const $doc = $(document);
            const $salesType = $('#sales_type');
            const $accountsArea = $('#accounts_area');
            const $coaSetup = $('#coa_setup_id');
            const $dateArea = $('#date_area');
            const $saleTypeArea = $('#saleType_area');
            const $store = $('#store_id');
            const $product = $('#product_id');
            const $client = $('#client_id');
            const $quantity = $('#quantity');
            const $stock = $('#stock');
            const $creditLimit = $('#credit_limit');
            const $tbody = $('#tbody');
            const $totalAmount = $('#total_amount');
            const $discount = $('#discount');
            const $netPayable = $('#net_payable');
            const $limitCrossed = $('#limit_crosed');
            const $percentageInput = $('#percentage_input');
            const ajaxUrl = "{{ Route('admin.sales.edit', $data->id) }}";

            // --- Init ---
            $('.select').select2({
                allowClear: true
            });
            checkCreditLimitDisplay();

            // --- Event bindings ---
            $doc.on('submit', '#store_form', onSubmit);
            $salesType.on('change', onSalesTypeChange);
            $store.on('change', () => $tbody.empty() && calculate());
            $product.on('change', onProductChange);
            $client.on('change', onClientChange);
            $doc.on('click', '#add_item', onAddItem);
            $doc.on('click', '.remove_item', onRemoveItem);
            $doc.on('input change', '.rate, .qty', onQtyRateChange); // <-- NEW
            $doc.on('change', 'input[name="discount_type"]', onDiscountTypeChange);
            $doc.on('input change', '#percentage_input', onPercentageInputChange);
            $doc.on('input change', '#discount', onDiscountChange);

            // --- Core Functions ---

            function onSubmit(e) {
                e.preventDefault();
                $('.btn-spiner').show();
                $('.submit_btn').attr('disabled', true);

                if (parseFloat($netPayable.val()) <= 0) {
                    swalError("Invoice amount must be greater than 0!");
                    $('.btn-spiner').hide();
                    $('.submit_btn').attr('disabled', false);
                    return;
                }
                e.target.submit();
            }

            function onSalesTypeChange() {
                checkCreditLimitDisplay();
                const isCash = $salesType.val() === 'cash';
                $accountsArea.toggle(isCash);
                $coaSetup.prop('required', isCash);
                $dateArea.toggleClass('col-md-2', isCash).toggleClass('col-md-3', !isCash);
                $saleTypeArea.toggleClass('col-md-2', isCash).toggleClass('col-md-3', !isCash);
            }

            function onProductChange() {
                const store_id = $store.val(),
                    product_id = $product.val();
                if (!store_id) return swalError("Please select a Store"), $product.val('');
                if (!product_id) return $stock.val(0);

                ajaxRequest({
                    get_product: true,
                    store_id,
                    product_id
                }, (res) => {
                    if (res.status === 'success') {
                        $quantity.val(res.quantity);
                        $stock.val(res.stock);
                    }
                });
            }

            function onClientChange() {
                const client_id = $client.val();
                calculate();

                ajaxRequest({
                    get_balance: true,
                    client_id
                }, (res) => {
                    if (res.status !== 'success') return;
                    $creditLimit.val(res.balance || 0);
                    checkCreditLimitDisplay();

                    if (res.client?.discount > 0) {
                        const discount = res.client.discount;
                        $percentageInput.val(discount).show();
                        $('#percentage').prop('checked', true);
                        const total = parseFloat($totalAmount.val()) || 0;
                        const amount = Math.floor(total * discount / 100);
                        $discount.val(amount);
                        $netPayable.val(total - amount);
                        checkCreditLimitDisplay();
                    }
                });
            }

            function onAddItem() {
                const store_id = $store.val(),
                    product_id = $product.val(),
                    quantity = $quantity.val(),
                    client_id = $client.val();

                if (!store_id) return swalError("Please select a Store");
                if (!client_id) return swalError("Please select a Client");
                if (!product_id) return swalError("Please select a Product");
                if (!quantity || quantity == 0) return swalError("Please enter Quantity");
                if ($('.product_id' + product_id).length) return swalError("Product Already Added!");

                ajaxRequest({
                    get_stock: true,
                    store_id,
                    product_id,
                    quantity,
                    client_id
                }, (res) => {
                    if (res.status !== 'success') return swalError(res.data);

                    const tr = `
                        <tr>
                            <td class="text-center"><b class="serial"></b>
                                <input type="hidden" class="product_id${res.product.id}" name="product_id[]" value="${res.product.id}">
                            </td>
                            <td style="min-width: 250px;">${escapeHtml(res.product.name)}</td>
                            <td><input type="number" class="form-control rate" name="rate[]" value="${res.price}" min="0" step="any"></td>
                            <td><input type="number" class="form-control qty" name="qty[]" max="${res.stock}" value="${res.quantity}" step="any"></td>
                            <td><input type="text" class="form-control unit" readonly value="${escapeHtml(res.unit)}"></td>
                            <td><input type="number" class="form-control amount" name="amount[]" readonly value="${res.amount}"></td>
                            <td class="text-center"><button type="button" class="btn btn-xs btn-outline-danger remove_item"><i class="far fa-trash-alt"></i></button></td>
                        </tr>`;
                    $tbody.append(tr);
                    $product.find(`option[value='${product_id}']`).remove();
                    $product.val('');
                    calculate();
                });
            }

            function onRemoveItem() {
                $(this).closest('tr').remove();
                calculate();
            }

            // ✅ NEW — recalc per-row subtotal on qty/rate change
            function onQtyRateChange() {
                const $row = $(this).closest('tr');
                const rate = parseFloat($row.find('.rate').val()) || 0;
                const qty = parseFloat($row.find('.qty').val()) || 0;
                $row.find('.amount').val(rate * qty);
                calculate();
            }

            function calculate() {
                let total = 0;
                $tbody.find('tr').each(function(i) {
                    $(this).find('.serial').text(i + 1);
                    total += parseFloat($(this).find('.amount').val()) || 0;
                });
                $totalAmount.val(total);
                const discount = parseFloat($discount.val()) || 0;
                $netPayable.val(total - discount);
                checkCreditLimitDisplay();
            }

            function onDiscountTypeChange() {
                $percentageInput.toggle($(this).val() === 'percentage');
                checkCreditLimitDisplay();
            }

            function onPercentageInputChange() {
                const total = parseFloat($totalAmount.val()) || 0;
                let discount = Math.min(parseFloat($percentageInput.val()) || 0, 100);
                $percentageInput.val(discount);
                const amount = Math.floor(total * discount / 100);
                $discount.val(amount);
                $netPayable.val(total - amount);
                checkCreditLimitDisplay();
            }

            function onDiscountChange() {
                const total = parseFloat($totalAmount.val()) || 0;
                const discount = parseFloat($discount.val()) || 0;
                $netPayable.val(total - discount);
                checkCreditLimitDisplay();
            }

            // --- Helpers ---
            function ajaxRequest(data, success) {
                $.post(ajaxUrl, {
                    ...data,
                    _method: 'GET'
                }, success);
            }

            function swalError(text) {
                Swal.fire({
                    width: "22rem",
                    icon: "error",
                    position: 'top-right',
                    text,
                    toast: true,
                    showConfirmButton: false,
                    timer: 1500
                });
            }

            function escapeHtml(t) {
                return t ? String(t).replace(/[&<>"']/g, (m) =>
                    ({
                        "&": "&amp;",
                        "<": "&lt;",
                        ">": "&gt;",
                        '"': "&quot;",
                        "'": "&#039;"
                    } [m])
                ) : '';
            }

            function checkCreditLimitDisplay() {
                const balance = parseFloat($creditLimit.val()) || 0;
                const payable = parseFloat($netPayable.val()) || 0;
                const isCredit = $salesType.val() === 'credit';
                const crossed = isCredit && payable > balance;
                $limitCrossed.toggle(crossed);
                $(":submit").prop('disabled', crossed);
            }
        });
    </script>
@endpush
