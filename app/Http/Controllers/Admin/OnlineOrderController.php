<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Area;
use App\Models\Order;
use App\Models\Product;
use App\Models\Company;
use App\Models\CoaSetup;
use App\Models\AdminSetting;
use App\Models\OrderPackage;
use App\Models\OrderProduct;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\AccountTransaction;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Models\AccountTransactionAuto;
use Yajra\DataTables\Facades\DataTables;
use App\Services\ActionButtons\ActionButtons;

class OnlineOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            if (Auth::user()->hasRole('Moderator')) {
                $model = Order::with(['store', 'staff', 'area'])->where('created_by', Auth::user()->id)->orderBy('id', 'desc');
            } else {
                $model = Order::with(['store', 'staff', 'area'])->orderBy('id', 'desc');
            }
            $model->whereIn('status', ['Pending', 'Forward', 'On Route']);
            $type = request('type');
            if (!empty($type) && $type == 'trash') {
                $model->onlyTrashed();
            }
            return DataTables::eloquent($model)
                ->addIndexColumn()
                ->addColumn('date', function ($row) {
                    return date('d-m-Y', strtotime($row->date));
                })
                ->addColumn('net_amount', function ($row) {
                    return $row->due + $row->shipping_charge;
                })
                ->addColumn('potential_delivery_date', function ($row) {
                    return date('d-m-Y', strtotime($row->potential_delivery_date));
                })
                ->addColumn('order_status', function ($row) {
                    if ($row->status == 'Cancelled') {
                        $status = '<span class="btn btn-xs text-white px-2 bg-danger" style="min-width: 80px;">Cancelled</span>';
                    } elseif ($row->status == 'Successed') {
                        $status = '<span class="btn btn-xs text-white px-2 bg-success" style="min-width: 80px;">Successed</span>';
                    } else {
                        $status = '<a class="btn btn-xs text-white px-2 ';
                        if ($row->status == 'Pending') {
                            $status .= 'bg-primary';
                        } elseif ($row->status == 'On Route') {
                            $status .= 'bg-route';
                        } elseif ($row->status == 'Forward') {
                            $status .= 'bg-warning';
                        } elseif ($row->status == 'Delivered') {
                            $status .= 'bg-delivered';
                        } elseif ($row->status == 'Returned') {
                            $status .= 'bg-danger';
                        }
                        $status .= '" style="min-width: 80px;" href="' . (!Auth::user()->hasRole('Moderator') ? Route('admin.order-dashboard.edit', $row->id) : '') . '">' . $row->status . '</a>';
                    }
                    return $status;
                })
                ->addColumn('actions', function ($row) {
                    $type = request('type');
                    $data = [
                        'id' => $row->id,
                        'edit' => !empty($type) && $type == 'trash' ? false : true,
                    ];
                    $actionBtn = '<a class="btn btn-sm border-0 px-10px fs-15 btn-info tt" target="_blank" href="' . Route('admin.order.show', $row->id) . '" data-bs-toggle="tooltip" data-bs-placement="top" title="Print Voucher"><i class="fas fa-eye"></i></a>';
                    $trim = str_replace("STOS", '', $row->invoice);
                    $invoice = "STOC" . $trim;
                    $coll_transaction = AccountTransaction::withTrashed()->where('voucher_no', $invoice)->where('voucher_type', 'Retail Collection')->first();
                    if (in_array($row->status, ['Pending', 'Forward', 'On Route']) && is_null($coll_transaction)) {
                        return ActionButtons::actions($data, $actionBtn);
                    }
                    return '<div class="btn-group">' . $actionBtn . '</div>';
                })
                ->rawColumns(['checkbox', 'order_status', 'actions'])
                ->make(true);
        }

        $title = "Online Order Setup";
        return view('admin.online_order.index', compact('title'));
    }

	public function getOrderNo()
    {
        return DB::transaction(function () {

            $prefix = 'STOS';
            $yearMonth = Carbon::now()->format('Ym');

            $maxInvoice = Order::withTrashed()
                ->where('invoice', 'like', $prefix . $yearMonth . '%')
                ->lockForUpdate()
                ->selectRaw("MAX(CAST(SUBSTRING(invoice, 5) AS UNSIGNED)) as max_no")
                ->value('max_no');

            $nextNumber = $maxInvoice
                ? $maxInvoice + 1
                : (int) ($yearMonth . '0001');

            return $prefix . $nextNumber;
        });
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        if ($request->ajax() && $request->has('user_phone')) {
            $order = Order::where('user_phone', 'like', $request->user_phone)->orderBy('id', 'desc')->first();
            if ($order) {
                return response()->json(['status' => 'success', 'user_name' => $order->user_name, 'shipping_address' => $order->shipping_address]);
            }
        }

        if ($request->ajax() && $request->has('get_package')) {
            $package = OrderPackage::findOrFail($request->order_package_id);
            return response()->json([
                'status' => 'success',
                'data' => view('admin.online_order.partial.table', compact('package'))->render()
            ]);
        }

        if ($request->ajax() && $request->has('get_product')) {
            $stock = $this->stock($request->product_id, $request->store_id);
            return response()->json(['status' => 'success', 'stock' => $stock]);
        }

        if ($request->ajax() && $request->has('get_stock')) {
            $store_id = $request->store_id;
            $product_id = $request->product_id;
            $stock = $this->stock($product_id, $store_id);
            // if ($request->quantity > $stock) {
            //     return response()->json(['status' => 'error', 'data' => 'stock not available please decrease quantity!']);
            // } else {
            $product = Product::find($request->product_id);
            $price = $product->price->online_price;
            $amount = $request->quantity * $product->price->online_price;
            $unit = $product->attribute->name;
            return response()->json(['status' => 'success', 'product' => $product, 'unit' => $unit, 'quantity' => $request->quantity, 'stock' => $stock, 'price' => $price, 'amount' => $amount]);
            // }
        }

        $title = "Add New Order";
        $order_no = $this->getOrderNo();
        $products = Product::where('status', 1)->orderBy('name', 'asc')->get();
        $areas = Area::where('status', 1)->orderBy('name', 'asc')->get();
        $packages = OrderPackage::where('status', 1)->orderBy('name', 'asc')->get();
        return view('admin.online_order.create', compact('title', 'order_no', 'products', 'areas', 'packages'));
    }

    public static function stock($product_id, $store_id)
    {
        $liftings = DB::table('view_liftings')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $lifting_returns = DB::table('view_lifting_returns')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $sales = DB::table('view_sales')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $sales_returns = DB::table('view_sales_returns')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $online_sales = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('qty');
        $returnedSales = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('return_quantity');
        $online_sales_damaged = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('damaged_qty');
        $transfers = DB::table('view_transfers')->where('product_id', $product_id)->where('host_id', $store_id)->sum('qty');
        $receives = DB::table('view_transfers')->where('product_id', $product_id)->where('destination_id', $store_id)->sum('qty');

        return $liftings + $sales_returns + $receives - $lifting_returns - $sales - $online_sales - $transfers - $online_sales_damaged + $returnedSales;
    }

    /**
     * Store a newly created resource in storage.
     */
	 public function store(Request $request)
	{
		$request->validate([
			'user_name' => 'required',
			'user_phone' => 'required',
			'shipping_address' => 'required',
			'date' => 'required',
			'area_id' => 'required',
			'product_id' => 'required',
			'quantity' => 'required',
		]);
	
		$attempt = 0;
	
		do {
			try {
				DB::transaction(function () use ($request) {
	
					$invoice = $this->getOrderNo();
	
					$data = Order::create([
						'company_id' => Auth::user()->company_id ?? 1,
						'invoice' => $invoice,
						'order_code' => 'R' . mt_rand(111111, 999999),
		                'user_name'     => $request->user_name,
		                'user_phone'    => $request->user_phone,
		                'user_phone_alt'    => $request->user_phone_alt,
		                'shipping_charge'   => $request->shipping_charge,
		                'shipping_address'  => $request->shipping_address,
		                'area_id'           => $request->area_id,
		                'sub_total'         => $request->total_amount,
		                'total'             => $request->total_amount - $request->discount + $request->shipping_charge,
		                'discount'          => $request->discount,
		                'paid'              => 0,
		                'due'               => round($request->total_amount + $request->shipping_charge - $request->discount),
		                'advance'           => $request->advance ?? 0,
		                'order_type'        => 'online',
		                'status'            => 'Pending',
		                'coupon_id'         => null,
		                'order_note'        => null,
		                'payment_method'    => 'COD',
		                'order_note'        => $request->order_note,
		                'date'              => date('Y-m-d', strtotime($request->date)),
		                'potential_delivery_date' => date('Y-m-d', strtotime($request->potential_delivery_date)),
		                'pending_at' => Carbon::now(),
		                'created_by' => $request->created_by ?? Auth::user()->id,
					]);
	
					foreach ($request->product_id as $key => $product_id) {
						$discount = $request->total_amount > 0
							? ($request->discount / $request->total_amount) * $request->amount[$key]
							: 0;
	
						OrderProduct::create([
							'order_id' => $data->id,
							'product_id' => $product_id,
							'discount' => $discount,
							'sale_price' => $request->price[$key],
							'subtotal' => $request->amount[$key],
							'quantity' => $request->quantity[$key],
						]);
					}
				});
	
				break; // success
	
			} catch (\Illuminate\Database\QueryException $e) {
				// duplicate entry error
				if ($e->getCode() == 23000) {
					$attempt++;
				} else {
					throw $e;
				}
			}
	
		} while ($attempt < 3);
	
		return redirect()->route('admin.order.index')
			->withSuccessMessage('Added Successfully!');
	}

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $order = Order::findOrFail($id);
        return view('admin.order.print', compact('order'));

        if (Auth::user()->company_id) {
            $company = Company::find(Auth::user()->company_id);
            $title = $company->name;
            $informations = $company->address . '</br>' . $company->phone . ', ' . $company->email . ', ' . $company->website;
        } else {
            $title = 'Company Name Goes Here.';
            $informations = 'Company address will goes here </br> Mobile: 0967XXXXXX, Email: youremail@gmail.com, www.website.com';
        }
        $data = Order::findOrFail($id);
        $report_title = 'Order Voucher';
        // return view('admin.online_order.print', compact('title', 'informations', 'report_title', 'data'));
        $pdf = Pdf::loadView('admin.online_order.print', compact('title', 'informations', 'report_title', 'data'));
        // $pdf->setPaper('A4', 'landscape');
        return $pdf->stream('order_chalan_' . date('d_m_Y_H_i_s') . '.pdf');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, string $id)
    {
        if ($request->ajax() && $request->has('get_product')) {
            $store_id = $request->store_id;
            $old_qty = OrderProduct::with('order')->where('order_id', $id)->where('product_id', $request->product_id)->whereHas('order', function ($query) use ($store_id) {
                $query->where('store_id', $store_id);
            })->sum('quantity');
            $stock = $this->stock($request->product_id, $request->store_id) + $old_qty;
            return response()->json(['status' => 'success', 'stock' => $stock]);
        }

        if ($request->ajax() && $request->has('get_stock')) {
            $store_id = $request->store_id;
            $product_id = $request->product_id;
            $old_qty = OrderProduct::with('order')->where('order_id', $id)->where('product_id', $request->product_id)->whereHas('order', function ($query) use ($store_id) {
                $query->where('store_id', $store_id);
            })->sum('quantity');
            $stock = $this->stock($request->product_id, $request->store_id) + $old_qty;
            // if ($request->quantity > $stock) {
            //     return response()->json(['status' => 'error', 'data' => 'stock not available please decrease quantity!']);
            // } else {
            $product = Product::find($request->product_id);
            $price = $product->price->online_price;
            $amount = $request->quantity * $product->price->online_price;
            $unit = $product->attribute->name;
            return response()->json(['status' => 'success', 'product' => $product, 'unit' => $unit, 'quantity' => $request->quantity, 'stock' => $stock, 'price' => $price, 'amount' => $amount]);
            // }
        }

        $title = "Update Order";
        $products = Product::where('status', 1)->orderBy('name', 'asc')->get();
        $data = Order::findOrFail($id);
        $link = Route('admin.order.update', $id);
        $areas = Area::where('status', 1)->orderBy('name', 'asc')->get();
        return view('admin.online_order.edit', compact('title', 'products', 'data', 'link', 'areas'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'user_name' => 'required',
            'user_phone' => 'required',
            'shipping_address' => 'required',
            'date' => 'required',
            'area_id' => 'required',
            'product_id' => 'required',
            'quantity' => 'required',
        ]);

        DB::transaction(function () use ($request, $id) {
            $data = Order::findOrFail($id);
            OrderProduct::where('order_id', $id)->delete();

            $data->update([
                'user_name'         => $request->user_name,
                'user_phone'        => $request->user_phone,
                'user_phone_alt'    => $request->user_phone_alt,
                'shipping_charge'   => $request->shipping_charge,
                'shipping_address'  => $request->shipping_address,
                'area_id'           => $request->area_id,
                'sub_total'         => $request->total_amount,
                'total'             => $request->total_amount - $request->discount + $request->shipping_charge,
                'discount'          => $request->discount,
                'paid'              => 0,
                'due'               => $request->total_amount - $request->discount + $request->shipping_charge,
                'advance'           => $request->advance ?? $data->advance,
                'date'              => date('Y-m-d', strtotime($request->date)),
                'potential_delivery_date' => date('Y-m-d', strtotime($request->potential_delivery_date)),
                'order_note' => $request->order_note,
                'created_by' => Auth::user()->hasRole(['System Admin', 'Software Admin', 'Branch Incharge']) ? $request->created_by : $data->created_by,
                'updated_by' => Auth::user()->id,
            ]);

            foreach ($request->product_id as $key => $product_id) {
                $discount = $request->total_amount > 0 ? ($request->discount / $request->total_amount) * $request->amount[$key] : 0;
                OrderProduct::create([
                    'order_id'      => $data->id,
                    'product_id'    => $product_id,
                    'discount'      => $discount,
                    'sale_price'    => $request->price[$key],
                    'subtotal'      => $request->amount[$key],
                    'quantity'      => $request->quantity[$key],
                ]);
            }

            $transactions = AccountTransactionAuto::withTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Retail Sales')->count();
            if ($transactions > 0) {
                AccountTransactionAuto::withTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Retail Sales')->forceDelete();

                $trim = str_replace("STOS", '', $data->invoice);
                $invoice = "STOC" . $trim;
                AccountTransactionAuto::withTrashed()->where('voucher_no', $invoice)->where('voucher_type', 'Retail Collection')->forceDelete();

                $admin_setting = AdminSetting::first();
                if (@$admin_setting->accounting == 1) {
                    $client_head = CoaSetup::where('head_type', 'A')->where('head_name', 'Retail Client')->first();
                    $income_head = CoaSetup::where('head_type', 'I')->where('head_name', 'Retail Sale')->first();
                    $headCode = collect([
                        '0' => $client_head->head_code,
                        '1' => $income_head->head_code,
                    ]);

                    $debit_amount = collect([
                        '0' => $request->total_amount + $request->shipping_charge - $request->discount,
                        '1' => 0.00
                    ]);

                    $credit_amount = collect([
                        '0' => 0.00,
                        '1' => $request->total_amount + $request->shipping_charge - $request->discount,
                    ]);

                    $countHead = count($headCode);
                    $postData = [];
                    for ($i = 0; $i < $countHead; $i++) {
                        $coa = CoaSetup::where('company_id', (Auth::user()->company_id ?? 1))->where('head_code', $headCode[$i])->first();
                        $postData[] = [
                            'company_id'    => Auth::user()->company_id ?? 1,
                            'voucher_no'    => $data->invoice,
                            'voucher_type'  => "Retail Sales",
                            'voucher_date'  => date('Y-m-d', strtotime($request->date)),
                            'coa_setup_id'  => $coa->id,
                            'coa_head_code' => $headCode[$i],
                            'narration'     => 'Retail Sales Against Invoice No - ' . $data->invoice,
                            'debit_amount'  => $debit_amount[$i],
                            'credit_amount' => $credit_amount[$i],
                            'created_by'    => Auth::user()->id,
                            'posted'        => 1,
                            'approve'       => 1,
                            'approve_by'    => Auth::user()->id,
                            'created_at'    => Carbon::now(),
                            'updated_at'    => Carbon::now()
                        ];
                    }
                    AccountTransactionAuto::insert($postData);

                    $transactions = AccountTransactionAuto::where('voucher_no', $data->invoice)->where('voucher_type', 'Retail Sales')->get();

                    foreach ($transactions as $single) {
                        AccountTransaction::create([
                            'company_id'    => $single->company_id,
                            'account_transaction_auto_id' => $single->id,
                            'voucher_no'    => $single->voucher_no,
                            'voucher_type'  => $single->voucher_type,
                            'voucher_date'  => $single->voucher_date,
                            'coa_setup_id'  => $single->coa_setup_id,
                            'coa_head_code' => $single->coa_head_code,
                            'narration'     => $single->narration,
                            'debit_amount'  => $single->debit_amount,
                            'credit_amount' => $single->credit_amount,
                            'posted'        => $single->posted,
                            'approve'       => $single->approve,
                            'approve_by'    => $single->approve_by,
                            'created_by'    => $single->created_by,
                            'updated_by'    => $single->updated_by
                        ]);
                    }
                }
            }
        });

        return redirect()->route('admin.order.index')->withSuccessMessage('Updated Successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // Recovery Deleted Data
        if (request()->has('recovery') && request('recovery') == 'true') {
            DB::transaction(function () use ($id) {
                $data = Order::onlyTrashed()->findOrFail($id);
                AccountTransactionAuto::withTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Retail Sales')->restore();
                $trim = str_replace("STOS", '', $data->invoice);
                $invoice = "STOC" . $trim;
                AccountTransactionAuto::withTrashed()->where('voucher_no', $invoice)->where('voucher_type', 'Retail Collection')->restore();
                $data->restore();
            });
            return response()->json(['status' => 'success']);
        }

        // Delete Single Item Permanent
        if (request()->has('parmanent') && request('parmanent') == 'true') {
            DB::transaction(function () use ($id) {
                $data = Order::onlyTrashed()->findOrFail($id);
                AccountTransactionAuto::withTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Retail Sales')->forceDelete();
                $trim = str_replace("STOS", '', $data->invoice);
                $invoice = "STOC" . $trim;
                AccountTransactionAuto::withTrashed()->where('voucher_no', $invoice)->where('voucher_type', 'Retail Collection')->forceDelete();
                $data->forceDelete();
            });
            return response()->json(['status' => 'success']);
        }

        // Delete Single Item
        DB::transaction(function () use ($id) {
            $data = Order::findOrFail($id);
            $data->update(['deleted_by' => Auth::user()->id]);
            AccountTransactionAuto::withTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Retail Sales')->delete();
            $trim = str_replace("STOS", '', $data->invoice);
            $invoice = "STOC" . $trim;
            AccountTransactionAuto::withTrashed()->where('voucher_no', $invoice)->where('voucher_type', 'Retail Collection')->delete();
            $data->delete();
        });

        return response()->json(['status' => 'success']);
    }
}
