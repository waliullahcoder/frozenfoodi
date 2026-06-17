@extends('layouts.admin.create_app')

@section('content')
    <div class="row g-3">
        <div class="col-md-3 col-sm-6">
            <label for="store_id" class="form-label"><b>Store</b></label>
            <select name="store_id" id="store_id" class="select form-select" data-placeholder="Select Store">
                <option value=""></option>
                @foreach ($stores as $item)
                    <option value="{{ $item->id }}">
                        {{ $item->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="delivery_agent_id" class="form-label"><b>Delivery Agent</b></label>
            <select name="delivery_agent_id" id="delivery_agent_id" class="select form-select"
                data-placeholder="Select Delivery Agent">
                <option value=""></option>
                @foreach ($agents as $item)
                    <option value="{{ $item->id }}">{{ $item->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="collected_at" class="form-label"><b>Date <span class="text-danger">*</span></b></label>
            <input type="text" id="collected_at" name="collected_at" class="form-control date_picker"
                value="{{ date('d-m-Y') }}" required>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="coa_setup_id" class="form-label"><b>Cash Head</b></label>
            <select name="coa_setup_id" id="coa_setup_id" class="select form-select"
                data-placeholder="Select Cash Head">
                <option value=""></option>
                @foreach ($cash_heads as $item)
                    <option value="{{ $item->id }}" {{ old('coa_setup_id', 154) == $item->id ? 'selected' : '' }}>{{ $item->head_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="total_qty" class="form-label"><b>Total Orders</b></label>
            <input type="text" id="total_qty" class="form-control" value="0" readonly>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="total_value" class="form-label"><b>Total Orders Value</b></label>
            <input type="text" id="total_value" class="form-control" value="0" readonly>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="total_delivery_cost" class="form-label"><b>Total Delivery Cost</b></label>
            <input type="text" id="total_delivery_cost" class="form-control" value="0" readonly>
        </div>
        <div class="col-md-3 col-sm-6">
            <label for="total_amount" class="form-label"><b>Cash Amount</b></label>
            <input type="text" id="total_amount" class="form-control" value="0" readonly>
        </div>
        <div class="col-12">
            <div class="table-responsive">
                <table class="table table-bordered table-striped target-table align-middle mb-0">
                    <thead class="bg-primary border-primary text-white align-middle text-nowrap">
                        <tr>
                            <th class="py-1 text-center" width="30">SL.</th>
                            <th class="py-1">Invoice Date</th>
                            <th class="py-1">Delivery Date</th>
                            <th class="py-1">Invoice No</th>
                            <th class="py-1">Customer Name</th>
                            <th class="py-1">Phone</th>
                            <th class="py-1">Address</th>
                            <th class="py-1">Delivery Agent</th>
                            <th class="py-1">Delivery Cost</th>
                            <th class="py-1 text-center">Amount</th>
                            <th class="py-1" width="60">
                                <div class="custom-control custom-checkbox w-fit mx-auto">
                                    <input type="checkbox" class="custom-control-input" name="selectAll" id="checkAll">
                                    <label for="checkAll" class="custom-control-label"></label>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody id="tbody">
                        @foreach ($orders as $item)
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td class="text-nowrap">{{ $item->formattedDate }}</td>
                                <td class="text-nowrap">{{ $item->formattedDeliveryDate }}</td>
                                <td>{{ $item->invoice }}</td>
                                <td>{{ $item->user_name }}</td>
                                <td>{{ $item->user_phone }}</td>
                                <td>{{ $item->shipping_address }}</td>
                                <td>{{ @$item->agent->name }}</td>
                                <td class="text-center">{{ number_format($item->delivery_cost) }}</td>
                                <td class="text-center">{{ $item->due }}</td>
                                <td>
                                    <input type="hidden" id="delivery_cost_{{ $item->id }}"
                                        value="{{ $item->delivery_cost }}">
                                    <input type="hidden" id="due_{{ $item->id }}" value="{{ $item->due }}">
                                    <div class="custom-control custom-checkbox w-fit mx-auto">
                                        <input type="checkbox" class="custom-control-input order_id" name="order_id[]"
                                            value="{{ $item->id }}" id="order_id{{ $item->id }}">
                                        <label for="order_id{{ $item->id }}" class="custom-control-label"></label>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            $(document).on('change', '#store_id', function(e) {
                var store_id = $(this).val();
                var delivery_agent_id = $('#delivery_agent_id').val();
                var collected_at = $('#collected_at').val();
                $('#tbody').html('');

                $.ajax({
                    url: "{{ Route(request()->route()->getName()) }}",
                    type: "POST",
                    data: {
                        _method: 'GET',
                        store_id: store_id,
                        delivery_agent_id: delivery_agent_id,
                        date: collected_at,
                    },
                    success: (response) => {
                        if (response.status == 'success') {
                            var key = 1;
                            $.each(response.orders, function(key, item) {
                                var tr =
                                    `<tr>
                                        <td class="text-center" class="text-center">${++key}</td>
                                        <td class="text-nowrap">${item.formattedDate}</td>
                                        <td class="text-nowrap">${item.formattedDeliveryDate}</td>
                                        <td>${item.invoice}</td>
                                        <td>${item.user_name}</td>
                                        <td>${item.user_phone}</td>
                                        <td>${item.shipping_address}</td>
                                        <td>${item.agent?.name || ''}</td>
                                        <td class="text-center">${item.delivery_cost}</td>
                                        <td class="text-center">${item.due}</td>
                                        <td>
                                            <input type="hidden" id="delivery_cost_${item.id}" value="${item.delivery_cost}">
                                            <input type="hidden" id="due_${item.id}" value="${item.due}">
                                            <div class="custom-control custom-checkbox w-fit mx-auto">
                                                <input type="checkbox" class="custom-control-input order_id" name="order_id[]"
                                                    value="${item.id}" id="order_id${item.id}">
                                                <label for="order_id${item.id}" class="custom-control-label"></label>
                                            </div>
                                        </td>
                                    </tr>`;
                                $('#tbody').append(tr);
                            });
                        }
                    }
                });
                calc();
            });

            $(document).on('change', '#delivery_agent_id', function(e) {
                var delivery_agent_id = $(this).val();
                var store_id = $('#store_id').val();
                var collected_at = $('#collected_at').val();
                $('#tbody').html('');

                $.ajax({
                    url: "{{ Route(request()->route()->getName()) }}",
                    type: "POST",
                    data: {
                        _method: 'GET',
                        store_id: store_id,
                        delivery_agent_id: delivery_agent_id,
                        date: collected_at,
                    },
                    success: (response) => {
                        if (response.status == 'success') {
                            var key = 1;
                            $.each(response.orders, function(key, item) {
                                var tr =
                                    `<tr>
                                        <td class="text-center" class="text-center">${++key}</td>
                                        <td class="text-nowrap">${item.formattedDate}</td>
                                        <td class="text-nowrap">${item.formattedDeliveryDate}</td>
                                        <td>${item.invoice}</td>
                                        <td>${item.user_name}</td>
                                        <td>${item.user_phone}</td>
                                        <td>${item.shipping_address}</td>
                                        <td>${item.agent?.name || ''}</td>
                                        <td class="text-center">${item.delivery_cost}</td>
                                        <td class="text-center">${item.due}</td>
                                        <td>
                                            <input type="hidden" id="delivery_cost_${item.id}" value="${item.delivery_cost}">
                                            <input type="hidden" id="due_${item.id}" value="${item.due}">
                                            <div class="custom-control custom-checkbox w-fit mx-auto">
                                                <input type="checkbox" class="custom-control-input order_id" name="order_id[]"
                                                    value="${item.id}" id="order_id${item.id}">
                                                <label for="order_id${item.id}" class="custom-control-label"></label>
                                            </div>
                                        </td>
                                    </tr>`;
                                $('#tbody').append(tr);
                            });
                        }
                    }
                });
                calc();
            });

            $(document).on('change', '#checkAll', function(e) {
                if ($(this).is(':checked')) {
                    $('.order_id').prop('checked', true);
                } else {
                    $('.order_id').prop('checked', false);
                }
                calc();
            });

            $(document).on('change', '.order_id', function(e) {
                if ($('.order_id:checked').length == $('.order_id').length) {
                    $('#checkAll').prop('checked', true);
                } else {
                    $('#checkAll').prop('checked', false);
                }
                calc();
            });

            function calc() {
                var total_amount = 0;
                var total_delivery_cost = 0;
                $('.order_id:checked').each(function(index, value) {
                    var order_id = $(this).val();
                    total_amount += +$('#due_' + order_id).val();
                    total_delivery_cost += +$('#delivery_cost_' + order_id).val();
                });
                $('#total_value').val(total_amount.toFixed(0));
                $('#total_amount').val(total_amount.toFixed(0) - total_delivery_cost.toFixed(0));
                $('#total_delivery_cost').val(total_delivery_cost.toFixed(0));
                $('#total_qty').val($('.order_id:checked').length);
            }

            $(document).on('submit', '#store_form', function(e) {
                if ($('.order_id:checked').length == 0) {
                    e.preventDefault();
                    Swal.fire({
                        width: "22rem",
                        title: "Error!",
                        text: "Please select a Item",
                        icon: "error",
                        showConfirmButton: false,
                        timer: 1500
                    });
                }
            });
        });
    </script>
@endpush
