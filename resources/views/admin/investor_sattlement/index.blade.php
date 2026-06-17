@extends('layouts.admin.index_app')

@section('content')
    @php
        $currentRouteName = \Request::route()->getName();
        $link = Route($currentRouteName);
        $delete_link = str_replace('index', 'destroy', $currentRouteName);
    @endphp
    <div class="card-body">
        <table class="dataTable table align-middle" style="width:100%">
            <thead>
                <tr class="text-nowrap">
                    <th width="3"></th>
                    @if (Auth::user()->hasRole('Software Admin'))
                        <th>Company</th>
                    @endif
                    <th>Sattlement No.</th>
                    <th>Date</th>
                    <th>Investor Name</th>
                    <th>Amount</th>
                    <th width="110" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                {{-- @foreach ($data as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        @if (Auth::user()->hasRole('Software Admin'))
                            <td>{{ @$row->company->name }}</td>
                        @endif
                        <td>{{ $row->serial_no }}</td>
                        <td>{{ date('d-m-Y', strtotime(@$row->date)) }}</td>
                        <td>{{ @$row->investor->name }}</td>
                        <td>{{ @$row->amount }}</td>
                        <td class="text-end">
                            <div class='btn-group'>
                                @php
                                    $transaction = App\Models\AccountTransaction::where('voucher_no', $row->serial_no)
                                        ->where('credit_amount', '>', 0)
                                        ->where('voucher_type', 'Sattlement')
                                        ->first();
                                @endphp
                                @if ($row->approved == 0 && is_null($transaction))
                                    <a href="{{ Route('admin.investor-sattlement.edit', $row->id) }}"
                                        class="btn btn-sm btn-warning border-0 px-10px tt link-edit"
                                        data-bs-toggle="tooltip" data-bs-placement="top" title="Edit"><i
                                            class="far fa-pencil-alt"></i></a>
                                @endif
                                @if ($row->approved == 0 && is_null($transaction))
                                    <button type="button" class="btn btn-sm border-0 px-10px btn-danger tt link-delete"
                                        data-url="{{ Route('admin.investor-sattlement.destroy', $row->id) }}" data-bs-toggle="tooltip"
                                        data-bs-placement="top" title="Delete"><i class="far fa-trash-alt"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach --}}
            </tbody>
        </table>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            var table = $('.dataTable').dataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                ajax: {
                    url: "{{ $link }}",
                    type: "GET",
                    data: function(data) {
                        data.type = $('#filter').val();
                    }
                },
                columns: [{
                        data: "checkbox",
                        name: "checkbox",
                        orderable: false,
                        searchable: false,
                        width: '3'
                    },
                    @if (Auth::user()->hasRole('Software Admin'))
                        {
                            data: 'company.name',
                            name: 'company.name',
                        },
                    @endif {
                        data: 'serial_no',
                        name: 'serial_no'
                    },
                    {
                        data: 'date',
                        name: 'date',
                        orderable: false,
                        searchable: false,
                    },
                    {
                        data: 'investor.name',
                        name: 'investor.name'
                    },
                    {
                        data: 'amount',
                        name: 'amount'
                    },
                    {
                        data: 'actions',
                        name: 'actions',
                        orderable: false,
                        searchable: false,
                        className: "text-end",
                    },
                ],
                "fnDrawCallback": function(oSettings) {
                    const tooltips = document.querySelectorAll('.tt');
                    tooltips.forEach(t => {
                        new bootstrap.Tooltip(t);
                    });
                }
            });
        });
    </script>
@endpush
