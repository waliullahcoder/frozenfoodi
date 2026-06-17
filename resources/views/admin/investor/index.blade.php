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
                    <th>Investor Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th width="210" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>
@endsection

@push('js')
    <script type="text/javascript">
        $(document).ready(function() {
			var restored = false;
			var table = $('.dataTable').DataTable({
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
                        data: "DT_RowIndex",
                        name: "DT_RowIndex",
                        orderable: false,
                        searchable: false,
                        width: '3'
                    },
                    {
                        data: 'name',
                        name: 'name'
                    },
                    {
                        data: 'email',
                        name: 'email'
                    },
                    {
                        data: 'phone',
                        name: 'phone'
                    },
                    {
                        data: 'address',
                        name: 'address'
                    },
                    {
                        data: 'status',
                        name: 'status',
                        orderable: false,
                        searchable: false,
                    },
                    {
                        data: 'actions',
                        name: 'actions',
                        orderable: false,
                        searchable: false,
                        className: "text-end",
                    },
                ],

			    drawCallback: function () {
			
			        // restore ONLY once
			        if (!restored) {
			            let page = localStorage.getItem('dt_page');
			
			            if (page !== null) {
			                restored = true;
			                table.page(parseInt(page)).draw(false);
			                localStorage.removeItem('dt_page');
			            }
			        }
			
			        // tooltip
			        const tooltips = document.querySelectorAll('.tt');
			        tooltips.forEach(t => {
			            new bootstrap.Tooltip(t);
			        });
			    }
            });
			
			$(document).on('click', '.link-edit', function () {
			    localStorage.setItem('dt_page', table.page());
			    window.location.href = $(this).data('url');
			});
        });
    </script>
@endpush
