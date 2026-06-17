<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Order;
use App\Models\CoaSetup;
use App\Models\AdminSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\RemunerationPayment;
use App\Http\Controllers\Controller;
use App\Models\AccountTransactionAuto;
use Yajra\DataTables\Facades\DataTables;
use App\Models\RemunerationPaymentOrder;
use App\Services\ActionButtons\ActionButtons;

class RemunerationPaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        if (request()->ajax()) {
            $model = RemunerationPayment::with('transactions')->orderBy('id', 'desc');
            $type = request('type');
            if (!empty($type) && $type == 'trash') {
                $model->onlyTrashed();
            }
            return DataTables::eloquent($model)
                ->addIndexColumn()
                ->addColumn('date', function ($row) {
                    return date('d-m-Y', strtotime(@$row->date));
                })
                ->addColumn('actions', function ($row) {
                    $type = request('type');
                    $data = [
                        'id' => $row->id,
                        'edit' => !empty($type) && $type == 'trash' ? false : true,
                    ];

                    $delete = 'yes';
                    $edit = 'yes';
                    if (count($row->transactions) > 0) {
                        $delete = 'no';
                        $edit = 'no';
                    }
                    $addition_btns = [[
                        'parameter' => true,
                        'target' => '_self',
                        'title' => 'View Payments',
                        'route' => 'admin.remuneration-payment.show',
                        'icon' => '<i class="fas fa-eye"></i>',
                        'class' => 'btn btn-sm btn-primary mw-fit',
                    ]];

                    return ActionButtons::actions($data, $addition_btns, $delete, $edit);
                })
                ->rawColumns(['checkbox', 'actions'])
                ->make(true);
        }

        $title = "Remuneration Payments";
        return view('admin.remuneration-payment.index', compact('title'));
    }

    public function SerialNo()
    {
        $data = RemunerationPayment::withTrashed()->select(['serial_no'])->whereDate('created_at', '>=', date('Y-m-01'))->whereDate('created_at', '<=', date('Y-m-t'))->orderBy('id', 'desc')->first();
        if ($data) {
            $trim = str_replace("MP", '', $data->serial_no);
            $dataPrefix = (int)$trim + 1;
            $SerialNo = "MP" . $dataPrefix;
        } else {
            $SerialNo = "MP" . date('y') . date('m') . '001';
        }
        return $SerialNo;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        $month = $request->month ?? date('F');
        $year = $request->year ?? date('Y');
        $start_date = date('Y-m-01', strtotime($month . '-' . $year));
        $end_date = date('Y-m-t', strtotime($month . '-' . $year));
        $check_payment = RemunerationPayment::where('month', $month)->where('year', $year)->count();
        $orders = collect([]);
        if ($check_payment == 0) {
            $orders = Order::where(function ($query) use ($start_date, $end_date) {
                $query->whereBetween('delivered_at', [$start_date, $end_date])
                    ->orWhere('delivered_at', '<', $start_date);
            })
                ->whereIn('status', ['Delivered', 'Collected'])
                ->where('remuneration', false)
                ->get();
        }

        if ($request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'  => view('admin.remuneration-payment.partial.create-rows', ['orders' => $orders, 'month' => $month, 'year' => $year])->render()
            ]);
        }

        $title = 'Remuneration Payment';
        $current_time = Carbon::now();
        $cash_heads = CoaSetup::with('parent')->whereHas('parent', function ($query) {
            $query->whereIn('head_name', ['Cash In Hand', 'Cash at Bank']);
        })->get();
        return view('admin.remuneration-payment.create', compact('title', 'current_time', 'month', 'year', 'cash_heads', 'orders'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'date' => 'required',
            'month' => 'required',
            'year' => 'required',
            'coa_setup_id' => 'required',
            'order_qty' => 'required'
        ]);

        try {
            DB::transaction(function () use ($request) {
                $data = RemunerationPayment::create([
                    'coa_setup_id' => $request->coa_setup_id,
                    'serial_no' => $this->SerialNo(),
                    'year' => $request->year,
                    'month' => $request->month,
                    'date' => date('Y-m-d', strtotime($request->date)),
                    'order_qty' => $request->order_qty,
                    'order_amount' => $request->order_amount,
                    'qty_commission' => $request->qty_commission,
                    'amount_commission' => $request->amount_commission,
                    'total_commission' => $request->total_commission,
                    'created_by' => Auth::user()->id,
                ]);

                $orderIds = is_array($request->order_ids)
                    ? $request->order_ids
                    : explode(',', $request->order_ids);
                Order::whereIn('id', $orderIds)->update(['remuneration' => true]);

                $data->orders()->createMany(
                    array_map(fn($id) => ['order_id' => $id], $orderIds)
                );

                $admin_setting = AdminSetting::first();
                if (@$admin_setting->accounting == 1) {
                    $cash_head = CoaSetup::findOrFail($request->coa_setup_id);
                    $headCode = collect([
                        '0' => 40110,
                        '1' => $cash_head->head_code,
                    ]);
                    $countHead = count($headCode);

                    $debit_amount = collect([
                        '0' => round($data->total_commission),
                        '1' => 0.00
                    ]);

                    $credit_amount = collect([
                        '0' => 0.00,
                        '1' => round($data->total_commission),
                    ]);

                    $postData = [];
                    for ($i = 0; $i < $countHead; $i++) {
                        $coa = CoaSetup::where('company_id', Auth::user()->company_id ?? 1)->where('head_code', $headCode[$i])->first();
                        $postData[] = [
                            'company_id' => Auth::user()->company_id ?? 1,
                            'voucher_no' => $data->serial_no,
                            'voucher_type' => "Remuneration Payment",
                            'voucher_date' => date('Y-m-d', strtotime($request->date)),
                            'coa_setup_id' => $coa->id,
                            'coa_head_code' => $headCode[$i],
                            'narration' => 'Remuneration Payment against PAYMENT NO - ' . $data->serial_no,
                            'debit_amount' => $debit_amount[$i],
                            'credit_amount' => $credit_amount[$i],
                            'created_by' => Auth::user()->id,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now()
                        ];
                    }
                    AccountTransactionAuto::insert($postData);
                }
            });
        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }

        return redirect()->Route('admin.remuneration-payment.index')->withSuccessMessage('Created Successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $title = 'View Remuneration Payment';
        $data = RemunerationPayment::findOrFail($id);
        return view("admin.remuneration-payment.view", compact('data', 'title'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, string $id)
    {
        $data = RemunerationPayment::findOrFail($id);
        $month = $request->month ?? $data->month;
        $year = $request->year ?? $data->year;
        $start_date = date('Y-m-01', strtotime($month . '-' . $year));
        $end_date = date('Y-m-t', strtotime($month . '-' . $year));

        $check_payment = RemunerationPayment::whereNot('id', $id)->where('month', $month)->where('year', $year)->count();
        $orders = $this->getEditOrders($data, $start_date, $end_date, $check_payment);

        if ($request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data'  => view('admin.remuneration-payment.partial.edit-rows', compact('orders', 'month', 'year', 'data'))->render()
            ]);
        }

        $title = 'Update Payment';
        $cash_heads = CoaSetup::with('parent')->whereHas('parent', function ($query) {
            $query->whereIn('head_name', ['Cash In Hand', 'Cash at Bank']);
        })->get();

        return view('admin.remuneration-payment.edit', compact('title', 'data', 'month', 'year', 'cash_heads', 'orders'));
    }

    /**
     * Get orders for edit method
     */
    private function getEditOrders($data, $start_date, $end_date, $check_payment)
    {
        if ($check_payment > 0) {
            return [];
        }

        return Order::where(function ($query) use ($start_date, $end_date) {
            $query->whereBetween('delivered_at', [$start_date, $end_date])
                ->orWhere('delivered_at', '<', $start_date);
        })
            ->whereIn('status', ['Delivered', 'Collected'])
            ->where(function ($query) use ($data) {
                $query->where('remuneration', false)
                    ->orWhereIn('id', $data->orders->pluck('order_id')->toArray());
            })
            ->get();
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'date' => 'required',
            'month' => 'required',
            'year' => 'required',
            'coa_setup_id' => 'required',
            'order_qty' => 'required'
        ]);

        try {
            DB::transaction(function () use ($request, $id) {
                $data = RemunerationPayment::findOrFail($id);

                // Reverse Data
                Order::whereIn('id', $data->orders->pluck('order_id')->toArray())->update(['remuneration' => false]);
                RemunerationPaymentOrder::where('remuneration_payment_id', $data->id)->delete();
                AccountTransactionAuto::where('voucher_no', $data->serial_no)->where('voucher_type', 'Remuneration Payment')->forceDelete();
                // Reverse Data

                $data->update([
                    'coa_setup_id' => $request->coa_setup_id,
                    'year' => $request->year,
                    'month' => $request->month,
                    'date' => date('Y-m-d', strtotime($request->date)),
                    'order_qty' => $request->order_qty,
                    'order_amount' => $request->order_amount,
                    'qty_commission' => $request->qty_commission,
                    'amount_commission' => $request->amount_commission,
                    'total_commission' => $request->total_commission,
                    'updated_by' => Auth::user()->id,
                ]);

                $orderIds = is_array($request->order_ids)
                    ? $request->order_ids
                    : explode(',', $request->order_ids);
                Order::whereIn('id', $orderIds)->update(['remuneration' => true]);

                $data->orders()->createMany(
                    array_map(fn($id) => ['order_id' => $id], $orderIds)
                );

                $admin_setting = AdminSetting::first();
                if (@$admin_setting->accounting == 1) {
                    $cash_head = CoaSetup::findOrFail($request->coa_setup_id);
                    $headCode = collect([
                        '0' => 40110,
                        '1' => $cash_head->head_code,
                    ]);
                    $countHead = count($headCode);

                    $debit_amount = collect([
                        '0' => round($data->total_commission),
                        '1' => 0.00
                    ]);

                    $credit_amount = collect([
                        '0' => 0.00,
                        '1' => round($data->total_commission),
                    ]);

                    $postData = [];
                    for ($i = 0; $i < $countHead; $i++) {
                        $coa = CoaSetup::where('company_id', Auth::user()->company_id ?? 1)->where('head_code', $headCode[$i])->first();
                        $postData[] = [
                            'company_id' => Auth::user()->company_id ?? 1,
                            'voucher_no' => $data->serial_no,
                            'voucher_type' => "Remuneration Payment",
                            'voucher_date' => date('Y-m-d', strtotime($request->date)),
                            'coa_setup_id' => $coa->id,
                            'coa_head_code' => $headCode[$i],
                            'narration' => 'Remuneration Payment against PAYMENT NO - ' . $data->serial_no,
                            'debit_amount' => $debit_amount[$i],
                            'credit_amount' => $credit_amount[$i],
                            'created_by' => Auth::user()->id,
                            'created_at' => Carbon::now(),
                            'updated_at' => Carbon::now()
                        ];
                    }
                    AccountTransactionAuto::insert($postData);
                }
            });
        } catch (\Exception $e) {
            return back()->withErrors($e->getMessage());
        }

        return redirect()->Route('admin.remuneration-payment.index')->withSuccessMessage('Updated Successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                $data = RemunerationPayment::findOrFail($id);
                Order::whereIn('id', $data->orders->pluck('order_id')->toArray())->update(['remuneration' => false]);
                AccountTransactionAuto::where('voucher_no', $data->serial_no)->where('voucher_type', 'Remuneration Payment')->forceDelete();
                $data->update(['deleted_by' => Auth::user()->id]);
                $data->forceDelete();
            });
            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
