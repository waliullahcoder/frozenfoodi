@extends('layouts.admin.report_app')

@section('form')
    <div class="row g-3">
        <input type="hidden" name="print" value="true">
        <input type="hidden" name="filter" value="1">
        @if (Auth::user()->hasRole('Investor'))
            <input type="hidden" name="investor_id" value="{{ Auth::user()->investor->id }}">
            <div class="col-12">
                <label for="date_range" class="form-label"><b>Date <span class="text-danger">*</span></b></label>
                <input type="text" class="form-control date-range" name="date_range" id="date_range"
                    placeholder="Select Date Range" data-time-picker="true" data-format="DD-MM-Y" data-separator=" to "
                    autocomplete="off"
                    value="{{ date('d-m-Y', strtotime($start_date)) . ' to ' . date('d-m-Y', strtotime($end_date)) }}"
                    required>
            </div>
        @else
            <div class="col-sm-6">
                <label for="investor_id" class="form-label"><b>Investor <span class="text-danger">*</span></b></label>
                <select name="investor_id" id="investor_id" class="form-select select" data-placeholder="Select Investor"
                    required>
                    <option value=""></option>
                    @php
                        $investors = \App\Models\Investor::orderBy('id', 'desc')->get();
                    @endphp
                    @foreach ($investors as $item)
                        <option value="{{ $item->id }}" {{ request('investor_id') == $item->id ? 'selected' : '' }}>
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6">
                <label for="date_range" class="form-label"><b>Date <span class="text-danger">*</span></b></label>
                <input type="text" class="form-control date-range" name="date_range" id="date_range"
                    placeholder="Select Date Range" data-time-picker="true" data-format="DD-MM-Y" data-separator=" to "
                    autocomplete="off"
                    value="{{ date('d-m-Y', strtotime($start_date)) . ' to ' . date('d-m-Y', strtotime($end_date)) }}"
                    required>
            </div>
        @endif
    </div>
@endsection

@section('content')
    <table class="dataTable table table-bordered w-100">
        <thead>
            <tr>
                <th class="px-3 text-end" colspan="5">Previous Balance</th>
                <th class="px-3 text-end">{{ number_format($previous_balance, 2) }}</th>
            </tr>
            <tr>
                <th class="px-3 text-center" width="20">Sl#</th>
                <th class="px-3">Date</th>
                <th class="px-3">Remarks</th>
                <th class="px-3 text-end">Eligable</th>
                <th class="px-3 text-end">Payment</th>
                <th class="px-3 text-end">Balance</th>
            </tr>
        </thead>
        <tbody>
            @php
                $balance = $previous_balance;
                $amount_in = 0;
                $amount_out = 0;
            @endphp
            @foreach ($statements as $row)
                @php
                    $balance += $row['amount_in'] - $row['amount_out'];
                    $amount_in += $row['amount_in'];
                    $amount_out += $row['amount_out'];
                @endphp
                <tr class="text-nowrap">
                    <td class="text-center px-3">{{ $loop->iteration }}</td>
                    <td class="px-3">{{ date('d-m-Y', strtotime($row['date'])) }}</td>
                    <td class="px-3">{{ $row['remarks'] }}</td>
                    <td class="px-3 text-end">{{ number_format($row['amount_in'], 2) }}</td>
                    <td class="px-3 text-end">{{ number_format($row['amount_out'], 2) }}</td>
                    <td class="px-3 text-end">{{ number_format($row['balance'], 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            $('#dataTable').DataTable({
                "order": false,
                dom: 'Bfrtip',
                buttons: [
                    'excelHtml5',
                    {
                        'text': '<i class="fal fa-file-pdf"></i> Print',
                        'className': 'getPdf',
                    },
                ]
            });

            $(document).on('click', '.getPdf', function(e) {
                e.preventDefault();
                $('input[name="print"]').val('true');
                $('.filter_form')[0].setAttribute("target", "_blank");
                $('.filter_form')[0].submit();
            });

            $(document).on('click', '#filter_btn', function(e) {
                $('input[name="print"]').val('');
                $('.filter_form')[0].setAttribute("target", "_self");
            });
        });
    </script>
@endpush
