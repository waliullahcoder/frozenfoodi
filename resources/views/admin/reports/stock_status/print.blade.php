@extends('layouts.admin.print_app')

@section('content')
    <table class="table table-bordered table-condensed table-striped align-middle mb-3">
        @php
            $key = 1;
            use Carbon\Carbon;
        @endphp
        <thead>
            <tr class="text-nowrap">
                <th class="text-center" width="40px">Sl#</th>
                <th>Product Name</th>
                <th>Code</th>
                <th>UOM</th>
                <th class="text-right">Opening</th>
                <th class="text-right">Lifting</th>
                <th class="text-right">L Return</th>
                <th class="text-right">Sales</th>
                <th class="text-right">S Return</th>
                <th class="text-right">Transfer</th>
                <th class="text-right">Received</th>
                <th class="text-right">Online Delivery</th>
                <th class="text-right">Damaged</th>
                <th class="text-right">Balance</th>
            </tr>
        </thead>
        <tbody>
            @if (count($data) > 0)
                @php
                    $start = Carbon::parse($data['start_date']);
                    $end = Carbon::parse($data['end_date']);
                    $store_ids = (array) $data['store_id'];
                @endphp
                @foreach ($data['searched_products'] as $row)
                     @php
                        $opening_liftings = $data['liftings']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('qty');

                        $opening_lifting_returns = $data['lifting_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('qty');

                        $opening_sales = $data['sales']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('qty');

                        $opening_sales_returns = $data['sales_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('qty');

                        $opening_online_sales = $data['online_sales']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('qty');

                        $opening_online_returns = $data['online_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('return_quantity');

                        $opening_online_damaged = $data['online_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->lt($start))
                            ->sum('damaged_qty');

                        $opening_transfers = $data['transfer_or_receives']
                            ->where('product_id', $row->product_id)
                            ->filter(
                                fn($item) => isset($item->host_id, $item->date) &&
                                    in_array($item->host_id, $data['store_id']) &&
                                    Carbon::parse($item->date)->lt($start),
                            )
                            ->sum('qty');

                        $opening_receives = $data['transfer_or_receives']
                            ->where('product_id', $row->product_id)
                            ->filter(
                                fn($item) => isset($item->destination_id, $item->date) &&
                                    in_array($item->destination_id, $data['store_id']) &&
                                    Carbon::parse($item->date)->lt($start),
                            )
                            ->sum('qty');

                        $opening =
                            $opening_liftings +
                            $opening_sales_returns +
                            $opening_receives -
                            $opening_lifting_returns -
                            $opening_sales -
                            $opening_transfers -
                            $opening_online_sales -
                            $opening_online_damaged +
                            $opening_online_returns;

                        $liftings = $data['liftings']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $lifting_returns = $data['lifting_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $sales = $data['sales']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $sales_returns = $data['sales_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $online_sales = $data['online_sales']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $online_returns = $data['online_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('return_quantity');

                        $online_damaged = $data['online_returns']
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('damaged_qty');

                        $transfers = $data['transfer_or_receives']
                            ->whereIn('host_id', $data['store_id'])
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $receives = $data['transfer_or_receives']
                            ->whereIn('destination_id', $data['store_id'])
                            ->where('product_id', $row->product_id)
                            ->filter(fn($item) => Carbon::parse($item->date)->between($start, $end))
                            ->sum('qty');

                        $balance =
                            $opening +
                            $liftings +
                            $sales_returns +
                            $receives -
                            $lifting_returns -
                            $sales -
                            $transfers -
                            $online_sales -
                            $online_damaged +
                            $online_returns;
                    @endphp

                    @if (
                        $opening == 0 &&
                            $liftings == 0 &&
                            $sales_returns == 0 &&
                            $receives == 0 &&
                            $lifting_returns == 0 &&
                            $sales == 0 &&
                            $transfers == 0 &&
                            $online_sales == 0 &&
                            $online_returns == 0)
                        @continue
                    @endif
                    <tr>
                        <td class="text-center">{{ $key++ }}</td>
                        <td>{{ $row->name }}</td>
                        <td>{{ $row->code }}</td>
                        <td>{{ $row->attribute_name }}</td>
                        <td class="text-right">{{ number_format($opening, 2) }}</td>
                        <td class="text-right">
                            {{ number_format($liftings, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($lifting_returns, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($sales, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($sales_returns, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($transfers, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($receives, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($online_sales, 2) }}
                        </td>
                        <td class="text-right">
                            {{ number_format($online_damaged, 2) }}
                        </td>
                        <td class="text-right">{{ number_format($balance, 2) }}</td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>
    <div style="padding-top: 30px;">Print Date & Time : {{ date('d-m-Y h:i:s A') }}</div>
@endsection
