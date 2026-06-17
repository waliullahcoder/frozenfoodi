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
                    <th></th>
                    <th>Date</th>
                    <th>Invest No</th>
                    <th>Investor Name</th>
                    <th>Phone</th>
                    <th>Amount</th>
                    <th>Type</th>
                    <th>Sattled</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
            <tfoot class="bg-primary text-white">
                <tr>
                    <th colspan="5" class="text-end"></th>
                    <th class="text-white" id="totalAmount"></th>
                    <th colspan="3"></th>
                </tr>
            </tfoot>
        </table>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
            let table = $('.dataTable').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                ajax: {
                    url: "{{ $link }}",
                    type: "GET",
                    data: function(data) {
                        data.type = $('#filter').val();
                        data.customFilter = $('#customFilter').val();
                    },
                    dataSrc: function(json) {
                        $('#totalQty').html(json.totalQty ?? 0);
                        $('#totalAmount').html((json.totalAmount ?? 0).toLocaleString());
                        return json.data;
                    }
                },
                columns: [{
                        data: "DT_RowIndex",
                        orderable: false,
                        searchable: false,
                        width: '20'
                    },
                    {
                        data: 'date',
                        orderable: false,
                        searchable: false
                    },
                    {
                        data: 'invest_no'
                    },
                    {
                        data: 'investor.name',
                        defaultContent: ''
                    },
                    {
                        data: 'investor.phone',
                        defaultContent: ''
                    },
                    {
                        data: 'amount',
                        className: "text-end"
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: "text-center",
                        render: row =>
                            row.public == 1 ?
                            '<span class="btn btn-xs btn-warning text-white" style="min-width:80px;">Public</span>' :
                            '<span class="btn btn-xs btn-info text-white" style="min-width:80px;">Private</span>'
                    },
                    {
                        data: null,
                        orderable: false,
                        searchable: false,
                        className: "text-center",
                        render: row =>
                            row.sattled == 1 ?
                            '<span class="btn btn-xs btn-danger text-white" style="min-width:80px;">Sattled</span>' :
                            '<span class="btn btn-xs btn-success text-white" style="min-width:80px;">Running</span>'
                    },
                    {
                        data: 'actions',
                        orderable: false,
                        searchable: false,
                        className: "text-end",
                        width: '90'
                    }
                ],
                drawCallback: function() {
                    document.querySelectorAll('.tt').forEach(t => new bootstrap.Tooltip(t));
                }
            });

            // Add custom filter
            $('.dataTables_filter').append(`
                <select id="customFilter" class="form-select form-select-sm fs-12" style="width:80px;min-height:27px;display:inline-block;">
                    <option value="">All</option>
                    <option value="Closed">Closed</option>
                    <option value="On Going">On Going</option>
                </select>
            `);

            // Reload table on filter change
            $(document).on('change', '#customFilter', function() {
                table.draw(); // ✅ correct
            });
        });
    </script>
@endpush
