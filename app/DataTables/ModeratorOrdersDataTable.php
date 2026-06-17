<?php

namespace App\DataTables;

use App\Models\User;
use App\Models\AdditionalCost;
use App\Models\Order;
use App\Models\Sales;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;

class ModeratorOrdersDataTable extends DataTable
{
    protected string $startDate;
    protected string $endDate;
    protected ?object $cost;

    public function __construct()
    {
        $this->startDate = request('start_date')
            ? date('Y-m-d', strtotime(request('start_date')))
            : date('Y-m-01');

        $this->endDate = request('end_date')
            ? date('Y-m-d', strtotime(request('end_date')))
            : date('Y-m-t');

        $this->cost = AdditionalCost::first();
    }

    /**
     * Build the DataTable class.
     */
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        $start = $this->startDate;
        $end = $this->endDate;
        $cost = $this->cost;

        $statusColumns = [
            'pending'   => 'Pending',
            'forward'   => 'Forward',
            'on_route'  => 'On Route',
            'returned'  => 'Returned',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
        ];
        return (new EloquentDataTable($query))
            ->addIndexColumn()

            // 📦 Total Issued Orders
            ->addColumn('issue', fn($row) => $this->linkCount($row, 'date', [$start, $end]))

            // 🌀 Loop through status columns dynamically
            ->addColumn('pending', fn($row) => $this->linkCount($row, 'date', [$start, $end], 'Pending'))
            ->addColumn('forward', fn($row) => $this->linkCount($row, 'date', [$start, $end], 'Forward'))
            ->addColumn('on_route', fn($row) => $this->linkCount($row, 'date', [$start, $end], 'On Route'))
            ->addColumn('returned', fn($row) => $this->linkCount($row, 'date', [$start, $end], 'Returned'))
            ->addColumn('delivered', fn($row) => $this->linkCount($row, 'delivered_at', [$start, $end], 'Delivered'))

            // ❌ Cancelled
            ->addColumn('cancelled', function ($row) use ($start, $end) {
                $count = $row->moderatorOrders()
                    ->whereBetween('date', [$start, $end])
                    ->where('status', 'Cancelled')
                    ->count();

                return $this->linkIfCount($count, $row->id, 'Cancelled', $start, $end);
            })

            // ✅ Credit Sales
            ->addColumn('credit_sales', function ($row) use ($start, $end) {
                $count = Sales::where('created_by', $row->id)->whereBetween('date', [$start, $end])->count();
                if ($count <= 0) return '-';
                return $count;
            })

            // ✅ Credit Sales
            ->addColumn('credit_sales_amount', function ($row) use ($start, $end) {
                $count = Sales::where('created_by', $row->id)->whereBetween('date', [$start, $end])->sum(DB::raw('total_amount - discount'));
                if ($count <= 0) return '-';
                return $count;
            })

            // ✅ Credit Sales
            ->addColumn('credit_sales_earning', function ($row) use ($start, $end, $cost) {
                $qty = Sales::where('created_by', $row->id)->whereBetween('date', [$start, $end])->count();
                $amount = Sales::where('created_by', $row->id)->whereBetween('date', [$start, $end])->sum(DB::raw('total_amount - discount'));

                $commission = ($qty * $cost->moderator_cost) + (($cost->moderator_cost_percentage / 100) * $amount);
                return $commission > 0 ? round($commission, 2) : '-';
            })

            // ✅ Collected
            ->addColumn('collected', function ($row) use ($start, $end) {
                $count = $row->moderatorOrders()
                    ->whereBetween('delivered_at', [$start, $end])
                    ->whereIn('status', ['Collected', 'Delivered'])
                    ->count();

                return $this->linkIfCount($count, $row->id, 'Collected', $start, $end);
            })

            // 💰 Collected Amount
            ->addColumn('collected_amount', function ($row) use ($start, $end) {
                $amount = $row->moderatorOrders()
                    ->whereBetween('delivered_at', [$start, $end])
                    ->where('collected', true)
                    ->sum(DB::raw('sub_total - discount'));

                return $amount > 0 ? number_format($amount, 2) : '-';
            })

            // 💸 Moderator Earnings
            ->addColumn('moderator_earn', function ($row) use ($start, $end, $cost) {
                $orders = $row->moderatorOrders()
                    ->whereBetween('delivered_at', [$start, $end])
                    ->whereIn('status', ['Delivered', 'Collected'])
                    ->get();

                $qty = $orders->count();
                $amount = $orders->sum(fn($o) => $o->sub_total - $o->discount);
                $commission = ($qty * $cost->moderator_cost)
                    + (($cost->moderator_cost_percentage / 100) * $amount);

                return $commission > 0 ? round($commission, 2) : '-';
            })

            ->rawColumns([
                'issue',
                'pending',
                'forward',
                'on_route',
                'returned',
                'delivered',
                'collected',
                'cancelled',
            ])
            ->with($this->aggregateTotals($query));
    }

    /**
     * Aggregate footer totals.
     */
    protected function aggregateTotals($query): array
    {
        $start = $this->startDate;
        $end = $this->endDate;
        $cost = $this->cost;

        $rows = $query->get();

        $sum = fn($callback) => $rows->sum($callback);

        return [
            'total_issue' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('date', [$start, $end])->count()),
            'total_pending' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('date', [$start, $end])->where('status', 'Pending')->count()),
            'total_forward' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('date', [$start, $end])->where('status', 'Forward')->count()),
            'total_on_route' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('date', [$start, $end])->where('status', 'On Route')->count()),
            'total_returned' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('date', [$start, $end])->where('status', 'Returned')->count()),
            'total_delivered' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('delivered_at', [$start, $end])->where('status', 'Delivered')->count()),
            'total_collected' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('delivered_at', [$start, $end])->where('status', 'Collected')->count()),
            'total_cancelled' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('date', [$start, $end])->where('status', 'Cancelled')->count()),
            'total_collected_amount' => $sum(fn($r) => $r->moderatorOrders()->whereBetween('delivered_at', [$start, $end])->where('collected', true)->sum(DB::raw('sub_total - discount'))),
            'total_moderator_earn' => round($sum(function ($r) use ($start, $end, $cost) {
                $orders = $r->moderatorOrders()
                    ->whereBetween('delivered_at', [$start, $end])
                    ->whereIn('status', ['Delivered', 'Collected'])
                    ->get();
                $qty = $orders->count();
                $amount = $orders->sum(fn($o) => $o->sub_total - $o->discount);
                return ($qty * $cost->moderator_cost) + (($cost->moderator_cost_percentage / 100) * $amount);
            }), 2),
        ];
    }

    /**
     * Build reusable link generator.
     */
    protected function linkCount($row, string $column, array $range, string $status = null)
    {
        $query = $row->moderatorOrders()->whereBetween($column, $range);
        if ($status) $query->where('status', $status);

        $count = $query->count();

        return $this->linkIfCount($count, $row->id, $status, $range[0], $range[1]);
    }

    protected function linkIfCount($count, $id, $status, $start, $end)
    {
        if ($count <= 0) return '-';

        $url = route('admin.moderator-orders.index', [
            'view_orders' => true,
            'moderator_id' => $id,
            'status' => $status,
            'start_date' => $start,
            'end_date' => $end,
        ]);

        return "<a href='{$url}'>{$count}</a>";
    }

    /**
     * Base query.
     */
    public function query(User $model): QueryBuilder
    {
        $start = $this->startDate;
        $end = $this->endDate;

        $query = $model->with('moderatorOrders')
            ->withCount(['moderatorOrders as total_sales' => fn($q) => $q->whereBetween('date', [$start, $end])])
            ->whereHas('moderatorOrders', function ($q) use ($start, $end) {
                $q->whereBetween('date', [$start, $end]);
                if (request('store_id')) $q->where('store_id', request('store_id'));
            });

        if (Auth::user()->hasRole('Moderator')) {
            $query->where('id', Auth::id());
        }

        if (request('moderator_id')) {
            $query->whereIn('id', (array) request('moderator_id'));
        }

        return $query->orderByDesc('total_sales');
    }

    /**
     * Table config.
     */
    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('dataTable')
            ->columns($this->getColumns())
            ->minifiedAjax()
            ->selectStyleSingle()
            ->parameters([
                'dom' => "<'row g-2'<'col-sm-4'l><'col-sm-8 text-end'<'d-lg-flex justify-content-end'<'mb-2 mb-lg-0 me-1'f>B>>>t<'d-lg-flex align-items-center mt-2'<'me-auto mb-lg-0 mb-2'i><'mb-0'p>>",
                'lengthMenu' => [10, 20, 30, 40, 50],
                'buttons' => [
                    Button::make('reload'),
                    ['extend' => 'excel', 'text' => '<i class="fal fa-file-spreadsheet"></i> Excel'],
                    ['text' => '<i class="fal fa-file-pdf"></i> Print', 'className' => 'getPdf'],
                ],
                'drawCallback' => 'function() {
                    let json = this.api().ajax.json();
                    ["issue","pending","forward","on_route","returned","delivered","collected","cancelled","collected_amount","moderator_earn"]
                        .forEach(key => $("#" + key).html(json["total_" + key] ?? 0));
                }',
                'responsive' => true,
            ]);
    }

    /**
     * Columns config.
     */
    public function getColumns(): array
    {
        return [
            Column::make(['data' => 'DT_RowIndex', 'title' => 'SL#', 'orderable' => false, 'searchable' => false, 'class' => 'text-center', 'width' => 30]),
            Column::make(['data' => 'name', 'title' => 'Moderator', 'class' => 'text-nowrap']),
            Column::make(['data' => 'moderator_earn', 'title' => 'Moderator Earned', 'footer' => '<span id="moderator_earn"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'credit_sales_earning', 'title' => 'Credit Sales Earned', 'footer' => '<span id="credit_sales_earning"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'credit_sales', 'title' => 'Credit Sales', 'footer' => '<span id="credit_sales"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'credit_sales_amount', 'title' => 'Credit Sales Amount', 'footer' => '<span id="credit_sales_amount"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'issue', 'title' => 'Orders', 'footer' => '<span id="issue"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'collected', 'title' => 'Successful', 'footer' => '<span id="collected"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'collected_amount', 'title' => 'Sales Amount', 'footer' => '<span id="collected_amount"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'pending', 'title' => 'Pending', 'footer' => '<span id="pending"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'forward', 'title' => 'Forward', 'footer' => '<span id="forward"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'on_route', 'title' => 'On Route', 'footer' => '<span id="on_route"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'returned', 'title' => 'Return', 'footer' => '<span id="returned"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'delivered', 'title' => 'Delivered', 'footer' => '<span id="delivered"></span>', 'orderable' => false, 'class' => 'text-center']),
            Column::make(['data' => 'cancelled', 'title' => 'Cancelled', 'footer' => '<span id="cancelled"></span>', 'orderable' => false, 'class' => 'text-center']),
        ];
    }

    protected function filename(): string
    {
        return 'moderator_orders_' . now()->format('d_m_Y_h_i_s_A');
    }
}
