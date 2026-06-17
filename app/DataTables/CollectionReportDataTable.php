<?php

namespace App\DataTables;

use App\Models\Order;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class CollectionReportDataTable extends DataTable
{
    /**
     * Build the DataTable class.
     *
     * @param QueryBuilder $query Results from query() method.
     */
	public function dataTable(QueryBuilder $query): EloquentDataTable
	{
	    $totals = (clone $query)->selectRaw("
	        SUM(sub_total) as total_subtotal,
	        SUM(discount) as total_discount,
	        SUM(shipping_charge) as total_shipping,
	        SUM(due) as total_due,
	        SUM(delivery_cost) as total_delivery_cost,
	        SUM(due - delivery_cost) as grand_total
	    ")->first();
	
	    return (new EloquentDataTable($query))
	        ->addColumn('date', fn($row) => date('d-m-Y', strtotime($row->collected_at)))
	        ->addColumn('grand_total', fn($row) => $row->due - $row->delivery_cost)
	        ->with([
	            'total_subtotal'   => $totals->total_subtotal ?? 0,
	            'total_discount'   => $totals->total_discount ?? 0,
	            'total_shipping'   => $totals->total_shipping ?? 0,
	            'total'            => $totals->total_due ?? 0,
	            'deliveryCost'     => $totals->total_delivery_cost ?? 0,
	            'grandTotal'       => $totals->grand_total ?? 0,
	        ])
	        ->setRowId('id');
	}

    /**
     * Get the query source of dataTable.
     */
	public function query(Order $model): QueryBuilder
	{
	    $start_date = request('start_date')
	        ? date('Y-m-d', strtotime(request('start_date')))
	        : date('Y-m-01');
	
	    $end_date = request('end_date')
	        ? date('Y-m-d', strtotime(request('end_date')))
	        : date('Y-m-t');
	
	    $query = $model->with('store')
	        ->whereBetween('collected_at', [$start_date, $end_date])
	        ->where('collected', 1);
	
	    if (request('delivery_agent_id')) {
	        $query->where('delivery_agent_id', request('delivery_agent_id'));
	    }
	
	    if (request('store_id')) {
	        $query->where('store_id', request('store_id'));
	    }
	
	    return $query->orderBy('collected_at', 'asc');
	}

    /**
     * Optional method if you want to use the html builder.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('dataTable')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->dom('Bfrtip')
            ->selectStyleSingle()
            ->parameters([
                'buttons'      => [
                    Button::make('reload'),
                    [
                        'extend'  => 'excel',
                        'text'    => '<i class="fal fa-file-spreadsheet"></i> Exel',
                    ],
                    [
                        'text'    => '<i class="fal fa-file-pdf"></i> Print',
                        'className' => 'getPdf',
                    ],
                ],
                'scrollX' => true,
                'responsive' => false,
                'drawCallback' => 'function() {
				    let json = this.api().ajax.json();
				
				    $("#total_subtotal").html(json.total_subtotal);
				    $("#total_discount").html(json.total_discount);
				    $("#total_shipping").html(json.total_shipping);
				    $("#total").html(json.total);
				    $("#deliveryCost").html(json.deliveryCost);
				    $("#grandTotal").html(json.grandTotal);
                 }',
            ]);
    }

    /**
     * Get the dataTable columns definition.
     */
    public function getColumns(): array
    {
        return [
            Column::make([
                'data'      => 'date',
                'name'      => 'date',
                'title'     => 'Collection Date',
                'orderable' => false,
                'searchable' => false,
            ]),
            Column::make([
                'data'      => 'invoice',
                'name'      => 'invoice',
                'title'     => 'Invoice',
                'class'     => 'text-nowrap',
            ]),
            Column::make([
                'data'      => 'user_name',
                'name'      => 'user_name',
                'title'     => 'Customer Name',
                'class'     => 'text-nowrap',
            ]),
            Column::make([
                'data'      => 'user_phone',
                'name'      => 'user_phone',
                'title'     => 'Phone',
                'class'     => 'text-nowrap',
            ]),
            Column::make([
                'data'      => 'store.name',
                'name'      => 'store.name',
                'title'     => 'Store',
                'class'     => 'text-nowrap',
                'defaultContent'     => '',
            ]),
            Column::make([
                'data'      => 'sub_total',
                'name'      => 'sub_total',
                'title'     => 'Product Amount',
                'class'     => 'text-center',
                'footer'    => '<span id="total_subtotal"></span>',
            ]),
            Column::make([
                'data'      => 'discount',
                'name'      => 'discount',
                'title'     => 'Discount',
                'class'     => 'text-center',
                'footer'    => '<span id="total_discount"></span>',
            ]),
            Column::make([
                'data'      => 'shipping_charge',
                'name'      => 'shipping_charge',
                'title'     => 'Shipping Charge',
                'class'     => 'text-center',
                'footer'    => '<span id="total_shipping"></span>',
            ]),
            Column::make([
                'data'      => 'due',
                'name'      => 'due',
                'title'     => 'Total Amount',
                'class'     => 'text-center',
                'footer'    => '<span id="total"></span>',
            ]),
            Column::make([
                'data'      => 'delivery_cost',
                'name'      => 'delivery_cost',
                'title'     => 'Delivery Cost',
                'class'     => 'text-center',
                'footer'    => '<span id="deliveryCost"></span>',
            ]),
            Column::make([
                'data'      => 'grand_total',
                'name'      => 'grand_total',
                'title'     => 'Grand Total',
                'class'     => 'text-center',
                'footer'    => '<span id="grandTotal"></span>',
                'orderable' => false,
                'searchable' => false,
            ]),
        ];
    }

    /**
     * Get the filename for export.
     */
    protected function filename(): string
    {
        return 'collection_report_' . date('d_m_Y_h_i_s_A');
    }
}
