<?php

namespace App\Http\Controllers\Admin;

use Throwable;
use Exception;
use Carbon\Carbon;
use App\Models\Sales;
use App\Models\Staff;
use App\Models\Store;
use App\Models\Client;
use App\Models\Company;
use App\Models\Product;
use App\Models\CoaSetup;
use App\Models\AccessLog;
use App\Models\AdminMenu;
use App\Models\SalesList;
use App\Models\Collection;
use App\Models\ClientPrice;
use App\Models\SalesReturn;
use App\Models\AdminSetting;
use App\Models\DeliveryList;
use Illuminate\Http\Request;
use App\Models\OrderProduct;
use App\Models\CollectionData;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\SalesReturnList;
use App\Models\AdminMenuAction;
use Illuminate\Support\Facades\DB;
use App\Models\AccountTransaction;
use App\Models\Scopes\CompanyScope;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\AccountTransactionAuto;
use Yajra\DataTables\Facades\DataTables;
use Spatie\Permission\Models\Permission;
use App\Services\ActionButtons\ActionButtons;

const API_TOKEN = "zabcxpps-3p2u0j8t-poamlcuh-vfukis8d-gveezohu";
const SID = "BONTONBULK";
const DOMAIN = "https://smsplus.sslwireless.com";

class SalesController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $model = Sales::with(['company', 'store', 'client', 'staff'])->whereNotIn('sales_type', ['POS', 'running'])->latest('id');
            if (!is_null(request('invoice'))) {
                $model->where('invoice', request('invoice'));
            } else {
                if (!is_null(request('sales_date'))) {
                    $date =  date('Y-m-d', strtotime(request('sales_date')));
                    $model->where('date', $date);
                }
            }
            $type = request('type');
            if (!empty($type) && $type == 'trash') {
                $model->onlyTrashed();
            }
            return DataTables::eloquent($model)
                ->addColumn('checkbox', function ($row) {
                    $collection_data = CollectionData::with('collection')->whereHas('collection')->where('sales_id', $row->id)->first();
                    $transaction = AccountTransaction::withTrashed()->where('voucher_no', $row->invoice)->where('voucher_type', 'Sales')->first();
                    $coll_transaction = AccountTransaction::withTrashed()->where('voucher_no', @$collection_data->collection->payment_no)->where('voucher_type', 'Collection')->first();
                    $sales_return = SalesReturnList::with('sales_list')->whereHas('sales_list', function ($query) use ($row) {
                        $query->where('sales_id', $row->id);
                    })->first();
                    $delivery = DeliveryList::where('sales_id', $row->id)->first();
                    if (is_null($collection_data) && is_null($transaction) && is_null($coll_transaction) && is_null($sales_return) && is_null($delivery)) {
                        $checkbox = '<div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input ' . (!empty(request('type')) && request('type') == "trash" ? 'trash_multi_checkbox' : 'multi_checkbox') . '" id="' . $row->id . '" name="multi_checkbox[]" value="' . $row->id . '"><label for="' . $row->id . '" class="custom-control-label"></label></div>';
                        return $checkbox;
                    }
                })
                ->addColumn('date', function ($row) {
                    return date('d-m-Y', strtotime($row->date));
                })
                ->addColumn('actions', function ($row) {
                    $type = request('type');
                    $collection_data = CollectionData::with('collection')->whereHas('collection')->where('sales_id', $row->id)->first();
                    $data = [
                        'id' => $row->id,
                        'edit' => !empty($type) && $type == 'trash' ? false : true,
                    ];
                    $addiotional_buttons = '';
                    $addiotional_buttons .= '<a class="btn btn-sm border-0 px-10px fs-15 text-white tt btn-print-1" href="' . Route('admin.sales.show', $row->id) . '" target="_blank"  data-bs-toggle="tooltip" data-bs-placement="top" title="Chalan"><i class="fal fa-print"></i></a>';
                    $addiotional_buttons .= '<a class="btn btn-sm border-0 px-10px fs-15 text-white tt btn-print-2" href="' . Route('admin.sales.invoice', $row->id) . '" target="_blank"  data-bs-toggle="tooltip" data-bs-placement="top" title="Invoice"><i class="fal fa-file-pdf"></i></a>';
                    if (@$row->client->is_vat == 1) {
                        $addiotional_buttons .= '<a class="btn btn-sm border-0 px-10px fs-15 text-white tt btn-print-3" href="' . Route('admin.sales.vat', $row->id) . '" target="_blank"  data-bs-toggle="tooltip" data-bs-placement="top" title="Vat Chalan"><i class="fal fa-print-search"></i></a>';
                    }
                    $transaction = AccountTransaction::withTrashed()->where('voucher_no', $row->invoice)->where('voucher_type', 'Sales')->first();
                    $coll_transaction = AccountTransaction::withTrashed()->where('voucher_no', @$collection_data->collection->payment_no)->where('voucher_type', 'Collection')->first();
                    $sales_return = SalesReturnList::with('sales_list')->whereHas('sales_list', function ($query) use ($row) {
                        $query->where('sales_id', $row->id);
                    })->first();
                    if (is_null($collection_data) && is_null($transaction) && is_null($coll_transaction) && is_null($sales_return) || !is_null($collection_data) && $row->sales_type == 'cash' && is_null($transaction) && is_null($sales_return)) {
                        return ActionButtons::actions($data, $addiotional_buttons);
                    }
                    return '<div class="btn-group">' . $addiotional_buttons . '</div>';
                })
                ->rawColumns(['checkbox', 'actions'])
                ->make(true);
        }

        $title = "Daily Sales";
        $params = '';
        $currentRouteName = \Request::route()->getName();
        $menu = AdminMenu::where('route', $currentRouteName)->first();
        $edit = str_replace('index', 'edit', $menu->route);
        $menuAction = AdminMenuAction::where('route', $edit)->first();
        $currentRoutePermission = Permission::findById($menuAction->permission_id);
        if (!is_null($currentRoutePermission)) {
            if (auth()->user()->can($currentRoutePermission->name)) {
                $params .= '<form class="d-inline-flex gap-2" method="get" target="_blank" action="' . Route('admin.sales.search-edit') . '"><input type="text" class="form-control input-sm" id="invoice" name="invoice" style="width: 150px; min-height: auto;" placeholder="Invoice No."><button type="submit" class="btn btn-sm btn-warning tt"><i class="far fa-pencil-alt"></i></button></form>';
            }
        }
        $params .= '<input type="text" class="form-control dateFilter input-sm" id="sales_date" name="sales_date" style="width: 150px; min-height: auto;" value="" placeholder="Sales Date">';
        return view('admin.sales.index', compact('title', 'params'));
    }

    public function getOrderNo()
    {
        $first = date('Y-m-01');
        $last = new Carbon('last day of this month');
        $order = Sales::withoutGlobalScope(CompanyScope::class)->withTrashed()->select(['invoice'])->whereDate('created_at', '>=', $first)->whereDate('created_at', '<=', $last)->latest('id')->first();
        if ($order) {
            $trim = str_replace("STS", '', $order->invoice);
            $orderPrefix = (int)$trim + 1;
            $invoice = "STS" . $orderPrefix;
        } else {
            $invoice = "STS" . date('y') . date('m') . '000001';
        }
        return $invoice;
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (request()->ajax() && request()->has('get_balance')) {
            $client_id = request('client_id');
            $client = Client::findOrFail($client_id);
            $salesAmount = Sales::where('client_id', $client_id)->sum(DB::raw('total_amount - discount'));
            $paymentAmount = Collection::where('client_id', $client_id)->where('collection_type', '!=', 'adjust')->sum('amount');
            $returnAmount = SalesReturn::where('client_id', $client_id)->sum('amount');
            $balance = ($returnAmount + $paymentAmount + $client->credit_limit) - $salesAmount;
            return response()->json(['status' => 'success', 'balance' => $balance, 'client' => $client]);
        }

        if (request()->ajax() && request()->has('get_product')) {
            $quantity = 1;
            $product_id = request('product_id');
            $store_id = request('store_id');
            $stock = $this->stock($product_id, $store_id);
            return response()->json(['status' => 'success', 'quantity' => $quantity, 'stock' => $stock]);
        }

        if (request()->ajax() && request()->has('get_stock')) {
            $store_id = request('store_id');
            $product_id = request('product_id');

            $stock = $this->stock($product_id, $store_id);
            if (request('quantity') > $stock) {
                return response()->json(['status' => 'error', 'data' => 'stock not available please decrease quantity!']);
            }

            $product = Product::find(request('product_id'));
            $client_price = ClientPrice::where('client_id', request('client_id'))->where('product_id', request('product_id'))->first();
            $price = $client_price ? $client_price->client_price : $product->price->sale_price;
            $amount = request('quantity') * $price;
            $unit = $product->attribute->name ?? '';
            return response()->json(['status' => 'success', 'product' => $product, 'unit' => $unit, 'quantity' => request('quantity'), 'stock' => $stock, 'price' => $price, 'amount' => $amount]);
        }

        $title = 'Add New Sales';
        $invoice = $this->getOrderNo();
        $stores = Store::where('status', 1)->get();
        $products = Product::where('status', 1)->orderBy('name', 'asc')->get();
        $clients = Client::where('status', 1)->orderBy('name', 'asc')->get();
        $staffs = Staff::where('status', 1)->where('type', 'sales')->orderBy('name', 'asc')->get();
        $cash_heads = CoaSetup::with('parent')->whereHas('parent', function ($query) {
            $query->whereIn('head_name', ['Cash In Hand', 'Cash at Bank']);
        })->get();
        return view('admin.sales.create', compact('title', 'clients', 'invoice', 'stores', 'staffs', 'products', 'cash_heads'));
    }

    public static function stock($product_id, $store_id)
    {
        $liftings = DB::table('view_liftings')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $lifting_returns = DB::table('view_lifting_returns')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $sales = DB::table('view_sales')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $sales_returns = DB::table('view_sales_returns')->where('store_id', $store_id)->where('product_id', $product_id)->sum('qty');
        $online_sales = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('qty');
        $returnedSales = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['Returned'])->where('product_id', $product_id)->sum('return_quantity');
        $online_sales_damaged = DB::table('view_online_sales')->where('is_stock', 1)->where('store_id', $store_id)->whereIn('status', ['Returned'])->where('product_id', $product_id)->sum('damaged_qty');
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
            'sales_type'    => 'required',
            'date'          => 'required',
            'client_id'     => 'required',
            'store_id'      => 'required',
            'product_id'    => 'required',
            'qty'           => 'required',
        ]);

        $client = Client::find($request->client_id);
        $admin_setting = AdminSetting::first();
        if (@$admin_setting->accounting == 1 && is_null($client->coa)) {
            return redirect()->back()->withErrors('Please Setup a clients account!');
        }

        $client_id = $request->client_id;
        $client = Client::findOrFail($client_id);
        $salesAmount = Sales::where('client_id', $client_id)->sum(DB::raw('total_amount - discount'));
        $paymentAmount = Collection::where('client_id', $client_id)->where('collection_type', '!=', 'adjust')->sum('amount');
        $returnAmount = SalesReturn::where('client_id', $client_id)->sum('amount');
        $balance = ($returnAmount + $paymentAmount + $client->credit_limit) - $salesAmount;

        if ($request->sales_type == 'credit' && $balance < $request->net_payable) {
            return redirect()->back()->withErrors('Insufficient Credit Limit please check client limitation');
        }

        try {
            DB::transaction(function () use ($request, $admin_setting, &$sales) {
                $company_id = Auth::user()->company_id ?? 1;
                $user_id = Auth::user()->id;
                $date = date('Y-m-d', strtotime($request->date));
                $store_id = $request->store_id;
                $client_id = $request->client_id;
                $sales_type = $request->sales_type;

                // --- Compute totals ---
                $total_amount = collect($request->amount)->sum();
                $discount = $request->discount ?? 0;
                $net_amount = $total_amount - $discount;

                // --- Create main sale ---
                $sales = Sales::create([
                    'company_id'   => $company_id,
                    'store_id'     => $store_id,
                    'client_id'    => $client_id,
                    'coa_setup_id' => $request->coa_setup_id,
                    'invoice'      => $this->getOrderNo(),
                    'date'         => $date,
                    'sales_type'   => $sales_type,
                    'total_amount' => $total_amount,
                    'discount'     => $discount,
                    'total_paid'   => $sales_type === 'cash' ? $request->net_payable : 0,
                    'created_by'   => $user_id,
                    'staff_id'     => $request->staff_id,
                ]);

                // --- Prepare product sale details ---
                foreach ($request->product_id as $key => $product_id) {
                    $qty = $request->qty[$key];
                    $rate = $request->rate[$key];
                    $amount = $request->amount[$key];
                    $order_product_id = $request->order_product_id[$key] ?? null;

                    $stock = $this->stock($product_id, $store_id);
                    if ($qty > $stock) {
                        $product = Product::find($product_id);
                        throw new Exception("Stock not available for {$product->name}");
                    }

                    if ($order_product_id) {
                        OrderProduct::where('id', $order_product_id)->update(['delivered' => 1]);
                    }

                    $line_discount = $total_amount > 0 ? ($discount / $total_amount) * $amount : 0;

                    SalesList::create([
                        'company_id'      => $company_id,
                        'sales_id'        => $sales->id,
                        'store_id'        => $store_id,
                        'client_id'       => $client_id,
                        'product_id'      => $product_id,
                        'order_product_id' => $order_product_id,
                        'rate'            => $rate,
                        'qty'             => $qty,
                        'amount'          => $amount,
                        'discount'        => $line_discount,
                        'collection'      => $sales_type === 'cash' ? ($amount - $line_discount) : 0,
                    ]);
                }

                // --- Handle accounting (if enabled) ---
                $client = Client::find($client_id);

                if (!empty($admin_setting->accounting) && $admin_setting->accounting == 1 && $client->coa) {
                    $income_head = CoaSetup::where('head_type', 'I')->where('head_name', 'Whole Sale')->first();

                    $entries = [
                        [
                            'head_code'     => $client->coa->head_code,
                            'debit_amount'  => $net_amount,
                            'credit_amount' => 0.00,
                        ],
                        [
                            'head_code'     => $income_head->head_code ?? null,
                            'debit_amount'  => 0.00,
                            'credit_amount' => $net_amount,
                        ],
                    ];

                    $accountEntries = collect($entries)->map(function ($entry) use ($company_id, $sales, $date, $user_id) {
                        $coa = CoaSetup::where('company_id', $company_id)->where('head_code', $entry['head_code'])->first();

                        return [
                            'company_id'      => $company_id,
                            'voucher_no'      => $sales->invoice,
                            'voucher_type'    => "Sales",
                            'voucher_date'    => $date,
                            'coa_setup_id'    => $coa?->id,
                            'coa_head_code'   => $entry['head_code'],
                            'narration'       => 'Product Sales Against Invoice No - ' . $sales->invoice,
                            'debit_amount'    => $entry['debit_amount'],
                            'credit_amount'   => $entry['credit_amount'],
                            'created_by'      => $user_id,
                            'created_at'      => now(),
                            'updated_at'      => now(),
                        ];
                    })->all();

                    AccountTransactionAuto::insert($accountEntries);
                }

                // --- Handle cash collection ---
                if ($sales_type === 'cash') {
                    $payment_no = Collection::withoutGlobalScope(CompanyScope::class)
                        ->withTrashed()
                        ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                        ->latest('id')
                        ->value('payment_no');

                    if ($payment_no) {
                        $next = (int) str_replace('STC', '', $payment_no) + 1;
                        $payment_no = 'STC' . $next;
                    } else {
                        $payment_no = 'STC' . date('ym') . '000001';
                    }

                    $collection = Collection::create([
                        'company_id'     => $company_id,
                        'client_id'      => $client_id,
                        'payment_no'     => $payment_no,
                        'amount'         => $net_amount,
                        'payment_date'   => $date,
                        'collection_type' => 'collection',
                        'payment_type'   => $sales_type,
                        'remarks'        => 'Paid on Sale',
                        'sales_id'       => $sales->id,
                        'created_by'     => $user_id,
                    ]);

                    CollectionData::create([
                        'collection_id'  => $collection->id,
                        'sales_id'       => $sales->id,
                        'amount'         => $net_amount,
                    ]);

                    if (!empty($admin_setting->accounting) && $admin_setting->accounting == 1 && $client->coa) {
                        $cash_head = CoaSetup::find($request->coa_setup_id);

                        $entries = [
                            [
                                'head_code'     => $cash_head->head_code,
                                'debit_amount'  => $net_amount,
                                'credit_amount' => 0.00,
                            ],
                            [
                                'head_code'     => $client->coa->head_code,
                                'debit_amount'  => 0.00,
                                'credit_amount' => $net_amount,
                            ],
                        ];

                        $accountEntries = collect($entries)->map(function ($entry) use ($company_id, $payment_no, $date, $user_id) {
                            $coa = CoaSetup::where('company_id', $company_id)
                                ->where('head_code', $entry['head_code'])
                                ->first();

                            return [
                                'company_id'    => $company_id,
                                'voucher_no'    => $payment_no,
                                'voucher_type'  => "Collection",
                                'voucher_date'  => $date,
                                'coa_setup_id'  => $coa?->id,
                                'coa_head_code' => $entry['head_code'],
                                'narration'     => 'Collection Against PAYMENT NO - ' . $payment_no,
                                'debit_amount'  => $entry['debit_amount'],
                                'credit_amount' => $entry['credit_amount'],
                                'created_by'    => $user_id,
                                'created_at'    => now(),
                                'updated_at'    => now(),
                            ];
                        })->all();

                        AccountTransactionAuto::insert($accountEntries);
                    }
                }

                // --- Log action ---
                $store = Store::find($store_id);
                $productDetails = collect($request->product_id)->map(function ($pid, $key) use ($request) {
                    $p = Product::find($pid);
                    return "{$p->name} Quantity: {$request->qty[$key]} {$p->attribute->name}";
                })->implode(', ');

                AccessLog::create([
                    'date_time'   => now(),
                    'page'        => 'Sales',
                    'action'      => 'Add',
                    'description' => "Created new sale (Invoice: {$sales->invoice}) for client {$client->name}, from store {$store->name}, amount: {$sales->total_amount}, discount: {$sales->discount}, products: {$productDetails}, type: {$sales_type}.",
                    'user_id'     => $user_id,
                ]);
            });
        } catch (Throwable $e) {
            return back()->withErrors('Stock not available!');
        }

        return redirect()->route('admin.sales.index')->withSuccessMessage('Created Successfully!');
    }

    function singleSms($msisdn, $messageBody, $csmsId)
    {
        $params = [
            "api_token" => API_TOKEN,
            "sid" => SID,
            "msisdn" => $msisdn,
            "sms" => $messageBody,
            "csms_id" => $csmsId
        ];
        $url = trim(DOMAIN, '/') . "/api/v3/send-sms";
        $params = json_encode($params);

        return $this->callApi($url, $params);
    }

    public static function callApi($url, $params)
    {
        $ch = curl_init(); // Initialize cURL
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Content-Length: ' . strlen($params),
            'accept:application/json'
        ));

        $response = curl_exec($ch);
        curl_close($ch);
        return $response;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        if (Auth::user()->company_id) {
            $company = Company::find(Auth::user()->company_id);
            $logo = $company->logo;
            $title = $company->name;
            $informations = $company->address . '</br>' . $company->phone . ', ' . $company->email . ', ' . $company->website;
        } else {
            $logo = NULL;
            $title = 'Company Name Goes Here.';
            $informations = 'Company address will goes here </br> Mobile: 0967XXXXXX, Email: youremail@gmail.com, www.website.com';
        }
        $data = Sales::findOrFail($id);
        $report_title = 'Chalan';
        // return view('admin.sales.chalan', compact('title', 'logo', 'informations', 'report_title', 'data'));
        $pdf = Pdf::loadView('admin.sales.chalan', compact('title', 'logo', 'informations', 'report_title', 'data'));
        // $pdf->setPaper('A4', 'landscape');
        return $pdf->stream('chalan_' . date('d_m_Y_H_i_s') . '.pdf');
    }

    /**
     * Display the specified resource.
     */
    public function invoice(string $id)
    {
        if (Auth::user()->company_id) {
            $company = Company::find(Auth::user()->company_id);
            $hotline = $company->fax;
            $logo = $company->logo;
            $title = $company->name;
            $informations = $company->address . '</br>' . $company->phone . ', ' . $company->email . ', ' . $company->website;
        } else {
            $logo = null;
            $hotline = '01xxxxx-xxxxx';
            $title = 'Company Name Goes Here.';
            $informations = 'Company address will goes here </br> Mobile: 0967XXXXXX, Email: youremail@gmail.com, www.website.com';
        }
        $data = Sales::findOrFail($id);

        $total_sale_amount = Sales::whereNotIn('id', [$id])->where('client_id', $data->client_id)->sum('total_amount');
        $total_discount_amount = Sales::whereNotIn('id', [$id])->where('client_id', $data->client_id)->sum('discount');
        $total_paid_amount = Collection::where('client_id', $data->client_id)->where('payment_no', '!=', $data->invoice)->where('collection_type', '!=', 'adjust')->sum('amount');
        $opening = $total_sale_amount - ($total_discount_amount + $total_paid_amount);

        $report_title = 'Invoice';
        // return view('admin.sales.invoice', compact('title', 'logo', 'informations', 'hotline', 'report_title', 'data', 'opening'));
        $pdf = Pdf::loadView('admin.sales.invoice', compact('title', 'logo', 'informations', 'hotline', 'report_title', 'data', 'opening'));
        // $pdf->setPaper('A4', 'landscape');
        return $pdf->stream('sales_invoice_' . date('d_m_Y_H_i_s') . '.pdf');
    }

    /**
     * Display the specified resource.
     */
    public function vat(string $id)
    {
        if (Auth::user()->company_id) {
            $company = Company::find(Auth::user()->company_id);
            $logo = $company->logo;
            $title = $company->name;
            $informations = $company->address . '</br>' . $company->phone . ', ' . $company->email . ', ' . $company->website;
        } else {
            $logo = NULL;
            $title = 'Company Name Goes Here.';
            $informations = 'Company address will goes here </br> Mobile: 0967XXXXXX, Email: youremail@gmail.com, www.website.com';
        }
        $data = Sales::findOrFail($id);

        $report_title = 'Vat Chalan';
        return view('admin.sales.vat', compact('title', 'logo', 'informations', 'report_title', 'data'));
        $pdf = Pdf::loadView('admin.sales.vat', compact('title', 'logo', 'informations', 'report_title', 'data'));
        $pdf->setPaper('A4');
        return $pdf->stream('sales_invoice_' . date('d_m_Y_H_i_s') . '.pdf');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        if (request()->ajax() && request()->has('get_balance')) {
            $client_id = request('client_id');
            $client = Client::findOrFail($client_id);
            $salesAmount = Sales::where('client_id', $client_id)->where('id', '!=', $id)->sum(DB::raw('total_amount - discount'));
            $paymentAmount = Collection::where('client_id', $client_id)->where('sales_id', '!=', $id)->where('collection_type', '!=', 'adjust')->sum('amount');
            $returnAmount = SalesReturn::where('client_id', $client_id)->sum('amount');
            $balance = ($returnAmount + $paymentAmount + $client->credit_limit) - $salesAmount;
            return response()->json(['status' => 'success', 'balance' => $balance, 'client' => $client]);
        }

        if (request()->ajax() && request()->has('get_product')) {
            $quantity = 1;
            $product_id = request('product_id');
            $store_id = request('store_id');
            $stock = $this->stock($product_id, $store_id);
            $sales = SalesList::where('sales_id', $id)->where('store_id', $store_id)->where('product_id', $product_id)->first();
            $stock = $this->stock($product_id, $store_id) + ($sales->qty ?? 0);
            return response()->json(['status' => 'success', 'quantity' => $quantity, 'stock' => $stock]);
        }

        if (request()->ajax() && request()->has('get_stock')) {
            $store_id = request('store_id');
            $product_id = request('product_id');

            $sales = SalesList::where('sales_id', $id)->where('store_id', $store_id)->where('product_id', $product_id)->first();
            $stock = $this->stock($product_id, $store_id) + ($sales->qty ?? 0);
            if (request('quantity') > $stock) {
                return response()->json(['status' => 'error', 'data' => 'stock not available please decrease quantity!']);
            }

            $product = Product::find(request('product_id'));
            $client_price = ClientPrice::where('client_id', request('client_id'))->where('product_id', request('product_id'))->first();
            $price = $client_price ? $client_price->client_price : $product->price->sale_price;
            $amount = request('quantity') * $price;
            $unit = $product->attribute->name ?? '';
            return response()->json(['status' => 'success', 'product' => $product, 'unit' => $unit, 'quantity' => request('quantity'), 'stock' => $stock, 'price' => $price, 'amount' => $amount]);
        }

        $title = 'Update Sales';
        $data = Sales::findOrFail($id);
        $stores = Store::where('status', 1)->get();
        $clients = Client::where('status', 1)->orderBy('name', 'asc')->get();
        $staffs = Staff::where('status', 1)->where('type', 'sales')->orderBy('name', 'asc')->get();
        $client = Client::findOrFail($data->client_id);
        $salesAmount = Sales::where('client_id', $data->client_id)->where('id', '!=', $id)->sum(DB::raw('total_amount - discount'));
        $paymentAmount = Collection::where('client_id', $data->client_id)->where('sales_id', '!=', $id)->where('collection_type', '!=', 'adjust')->sum('amount');
        $returnAmount = SalesReturn::where('client_id', $data->client_id)->sum('amount');
        $balance = ($returnAmount + $paymentAmount + $client->credit_limit) - $salesAmount;

        $products = Product::where('status', 1)->orderBy('name', 'asc')->get();
        $link = Route('admin.sales.update', $id);
        $cash_heads = CoaSetup::with('parent')->whereHas('parent', function ($query) {
            $query->whereIn('head_name', ['Cash In Hand', 'Cash at Bank']);
        })->get();
        return view('admin.sales.edit', compact('title', 'clients', 'stores', 'staffs', 'data', 'link', 'balance', 'products', 'cash_heads'));
    }

    public function searchEdit(Request $request)
    {
        if (is_null($request->invoice)) {
            return redirect()->route('admin.sales.index');
        }

        $title = 'Update Sales';
        $stores = Store::where('status', 1)->get();
        $clients = Client::where('status', 1)->orWhere('is_chain', 1)->orderBy('name', 'asc')->get();
        $staffs = Staff::where('status', 1)->where('type', 'sales')->orderBy('name', 'asc')->get();
        $data = Sales::where('invoice', $request->invoice)->latest('id')->first();
        $collection_data = CollectionData::with('collection')->whereHas('collection')->where('sales_id', $data->id)->first();
        if (!is_null($collection_data)) {
            return redirect()->back()->withErrors('Has Collection!');
        }

        $client = Client::findOrFail($data->client_id);
        $salesAmount = Sales::where('client_id', $data->client_id)->where('id', '!=', $data->id)->sum(DB::raw('total_amount - discount'));
        $paymentAmount = Collection::where('client_id', $data->client_id)->where('sales_id', '!=', $data->id)->where('collection_type', '!=', 'adjust')->sum('amount');
        $returnAmount = SalesReturn::where('client_id', $data->client_id)->sum('amount');
        $balance = ($returnAmount + $paymentAmount + $client->credit_limit) - $salesAmount;

        $link = Route('admin.sales.update', $data->id);
        $products = Product::where('status', 1)->orderBy('name', 'asc')->get();
        return view('admin.sales.edit', compact('title', 'clients', 'stores', 'staffs', 'data', 'link', 'balance', 'products'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'sales_type'    => 'required',
            'date'          => 'required',
            'client_id'     => 'required',
            'store_id'      => 'required',
            'product_id'    => 'required',
            'qty'           => 'required'
        ]);

        $client = Client::find($request->client_id);
        $admin_setting = AdminSetting::first();
        if (@$admin_setting->accounting == 1 && is_null($client->coa)) {
            return redirect()->back()->withErrors('Please Setup a clients account!');
        }

        $client_id = $request->client_id;
        $client = Client::findOrFail($client_id);
        $salesAmount = Sales::where('client_id', $client_id)->where('id', '!=', $id)->sum(DB::raw('total_amount - discount'));
        $paymentAmount = Collection::where('client_id', $client_id)->where('sales_id', '!=', $id)->where('collection_type', '!=', 'adjust')->sum('amount');
        $returnAmount = SalesReturn::where('client_id', $client_id)->sum('amount');
        $balance = ($returnAmount + $paymentAmount + $client->credit_limit) - $salesAmount;

        // For Next time Calculate Due for and Deduct with Client Credit Limitation;
        if ($request->sales_type == 'credit' && $balance < $request->net_payable) {
            return redirect()->back()->withErrors('Insufficient Credit Limit please check client limitation');
        }

        try {
            DB::transaction(function () use ($request, $id, $admin_setting) {
                $sales = Sales::findOrFail($id);
                $store_id = $request->store_id;

                // Delete existing dependent records (transactions + collections)
                $collection = Collection::withTrashed()->where('sales_id', $id)->first();
                AccountTransactionAuto::withTrashed()->where('voucher_no', $sales->invoice)->where('voucher_type', 'Sales')->forceDelete();
                if ($collection) {
                    AccountTransactionAuto::withTrashed()->where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->forceDelete();
                    $collection->forceDelete();
                }
                SalesList::where('sales_id', $id)->delete();

                // --- Calculate totals ---
                $total_amount = collect($request->amount)->sum();

                // --- Update Sales main record ---
                $sales->update([
                    'store_id'      => $store_id,
                    'client_id'     => $request->client_id,
                    'coa_setup_id'  => $request->coa_setup_id,
                    'date'          => Carbon::parse($request->date)->format('Y-m-d'),
                    'sales_type'    => $request->sales_type,
                    'total_amount'  => $total_amount,
                    'discount'      => $request->discount,
                    'total_paid'    => $request->sales_type === 'cash' ? $request->net_payable : 0,
                    'staff_id'      => $request->staff_id,
                    'updated_by'    => Auth::id(),
                ]);

                // --- Insert Sales list items ---
                foreach ($request->product_id as $key => $product_id) {
                    $existing = SalesList::where('sales_id', $id)->where('store_id', $store_id)->where('product_id', $product_id)->first();
                    $availableStock = $this->stock($product_id, $store_id) + ($existing->qty ?? 0);
                    $qty = $request->qty[$key];

                    if ($qty > $availableStock) {
                        $product = Product::find($product_id);
                        throw new Exception('Stock not available! Decrease quantity for ' . $product->name);
                    }

                    $lineDiscount = ($request->discount / $request->total_amount) * $request->amount[$key];
                    $isCash = $request->sales_type === 'cash';

                    SalesList::create([
                        'company_id'    => Auth::user()->company_id ?? 1,
                        'sales_id'      => $sales->id,
                        'store_id'      => $store_id,
                        'client_id'     => $request->client_id,
                        'product_id'    => $product_id,
                        'rate'          => $request->rate[$key],
                        'qty'           => $qty,
                        'amount'        => $request->amount[$key],
                        'discount'      => $lineDiscount,
                        'collection'    => $isCash ? ($request->amount[$key] - $lineDiscount) : 0.00,
                    ]);
                }

                // --- Accounting entries ---
                $client = Client::find($request->client_id);
                $isAccountingEnabled = @$admin_setting->accounting == 1 && $client->coa;

                if ($isAccountingEnabled) {
                    $income_head = CoaSetup::where('head_type', 'I')->where('head_name', 'Whole Sale')->first();
                    $headCodes = [$client->coa->head_code, $income_head->head_code];
                    $amount = $total_amount - $request->discount;

                    $entries = [
                        [
                            'coa_head_code' => $headCodes[0],
                            'debit' => $amount,
                            'credit' => 0.00,
                        ],
                        [
                            'coa_head_code' => $headCodes[1],
                            'debit' => 0.00,
                            'credit' => $amount,
                        ],
                    ];

                    foreach ($entries as $entry) {
                        $coa = CoaSetup::where('company_id', Auth::user()->company_id ?? 1)->where('head_code', $entry['coa_head_code'])->first();

                        AccountTransactionAuto::create([
                            'company_id' => Auth::user()->company_id ?? 1,
                            'voucher_no' => $sales->invoice,
                            'voucher_type' => "Sales",
                            'voucher_date' => Carbon::parse($request->date)->format('Y-m-d'),
                            'coa_setup_id' => $coa->id,
                            'coa_head_code' => $entry['coa_head_code'],
                            'narration' => "Product Sales Against Invoice No - {$sales->invoice}",
                            'debit_amount' => $entry['debit'],
                            'credit_amount' => $entry['credit'],
                            'created_by' => Auth::id(),
                        ]);
                    }
                }

                // --- Cash Collection Section ---
                if ($request->sales_type === 'cash') {
                    $firstOfMonth = Carbon::now()->startOfMonth();
                    $lastOfMonth = Carbon::now()->endOfMonth();

                    $latestPayment = Collection::withoutGlobalScope(CompanyScope::class)->withTrashed()->whereBetween('created_at', [$firstOfMonth, $lastOfMonth])->latest('id')->value('payment_no');

                    $payment_no = $latestPayment ? 'STC' . ((int)str_replace('STC', '', $latestPayment) + 1) : 'STC' . date('ym') . '000001';

                    $collection = Collection::create([
                        'company_id'    => Auth::user()->company_id ?? 1,
                        'client_id'     => $request->client_id,
                        'payment_no'    => $payment_no,
                        'amount'        => $request->net_payable,
                        'payment_date'  => Carbon::parse($request->date)->format('Y-m-d'),
                        'collection_type'   => 'collection',
                        'payment_type'  => 'cash',
                        'remarks'       => 'Paid on Sale',
                        'sales_id'      => $sales->id,
                        'created_by'    => Auth::id(),
                    ]);

                    CollectionData::create([
                        'collection_id' => $collection->id,
                        'sales_id'      => $sales->id,
                        'amount'        => $request->net_payable,
                    ]);

                    // Cash Accounting
                    if ($isAccountingEnabled) {
                        $cash_head  = CoaSetup::findOrFail($request->coa_setup_id);
                        $headCodes  = [$cash_head->head_code, $client->coa->head_code];
                        $amount     = $total_amount - $request->discount;

                        foreach ($headCodes as $index => $head) {
                            $coa = CoaSetup::where('company_id', Auth::user()->company_id ?? 1)->where('head_code', $head)->first();

                            AccountTransactionAuto::create([
                                'company_id'    => Auth::user()->company_id ?? 1,
                                'voucher_no'    => $payment_no,
                                'voucher_type'  => "Collection",
                                'voucher_date'  => Carbon::parse($request->date)->format('Y-m-d'),
                                'coa_setup_id'  => $coa->id,
                                'coa_head_code' => $head,
                                'narration'     => "Collection Against PAYMENT NO - {$payment_no}",
                                'debit_amount'  => $index === 0 ? $amount : 0.00,
                                'credit_amount' => $index === 1 ? $amount : 0.00,
                                'created_by'    => Auth::id(),
                            ]);
                        }
                    }
                }

                // --- Access Log ---
                $store = Store::find($store_id);
                $products_info = collect($request->product_id)->map(function ($id, $key) use ($request) {
                    $product = Product::find($id);
                    return "{$product->name} Quantity: {$request->qty[$key]} {$product->attribute->name}";
                })->join(', ');

                AccessLog::create([
                    'date_time' => Carbon::now(),
                    'page'      => 'Sales',
                    'action'    => 'Update',
                    'description' => "Updated sales invoice {$sales->invoice} for client {$client->name} from store {$store->name}.
                    Total: {$sales->total_amount}, Discount: {$sales->discount}, Products: {$products_info},
                    Type: " . ($request->sales_type === 'cash' ? 'Cash Sale' : 'Credit Sale'),
                    'user_id'   => Auth::id(),
                ]);
            });

            return redirect()->route('admin.sales.index')->withSuccessMessage('Updated Successfully!');
        } catch (Throwable $e) {
            return back()->withErrors($e->getMessage() ?? 'Stock not available!');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        // Recovery Deleted Data
        if (request()->has('recovery') && request('recovery') == 'true') {
            $data = Sales::onlyTrashed()->findOrFail($id);
            $collection = Collection::onlyTrashed()->where('sales_id', $id)->first();
            AccountTransactionAuto::onlyTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->restore();
            if ($collection) {
                AccountTransactionAuto::onlyTrashed()->where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->restore();
                $collection->restore();
            }
            $data->restore();
            return response()->json(['status' => 'success']);
        }

        // Delete Multiple Items Permanent
        if (request()->has('id') && request()->has('parmanent') && request('parmanent') == 'true') {
            foreach (request('id') as $id) {
                $data = Sales::onlyTrashed()->findOrFail($id);
                $collection = Collection::onlyTrashed()->where('sales_id', $id)->first();
                AccountTransactionAuto::onlyTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->forceDelete();
                if ($collection) {
                    AccountTransactionAuto::onlyTrashed()->where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->forceDelete();
                    $collection->forceDelete();
                }
                $data->forceDelete();
            }
            return response()->json(['status' => 'success']);
        }

        // Delete Single Item Permanent
        if (request()->has('parmanent') && request('parmanent') == 'true') {
            $data = Sales::onlyTrashed()->findOrFail($id);
            $collection = Collection::onlyTrashed()->where('sales_id', $id)->first();
            AccountTransactionAuto::onlyTrashed()->where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->forceDelete();
            if ($collection) {
                AccountTransactionAuto::onlyTrashed()->where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->forceDelete();
                $collection->forceDelete();
            }
            $data->forceDelete();
            return response()->json(['status' => 'success']);
        }

        // Delete Multiple Items
        if (request()->has('id')) {
            foreach (request('id') as $id) {
                $data = Sales::findOrFail($id);
                AccountTransactionAuto::where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->update(['deleted_by' => Auth::user()->id]);
                AccountTransactionAuto::where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->delete();

                $collection = Collection::where('sales_id', $id)->first();
                AccessLog::create([
                    'date_time' => Carbon::now(),
                    'page' => 'Sales',
                    'action' => 'Delete',
                    'description' => 'Sales delete invoice no ' . $data->invoice . (!is_null($collection) ? ' Collection delete ' . $collection->payment_no  : ''),
                    'user_id' => Auth::user()->id,
                ]);
                if (!is_null($collection)) {
                    AccountTransactionAuto::where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->update(['deleted_by' => Auth::user()->id]);
                    AccountTransactionAuto::where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->delete();
                    $collection->update(['deleted_by' => Auth::user()->id]);
                    $collection->delete();
                }

                $data->update(['deleted_by' => Auth::user()->id]);
                $data->delete();
            }
            return response()->json(['status' => 'success']);
        }

        $data = Sales::findOrFail($id);
        AccountTransactionAuto::where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->update(['deleted_by' => Auth::user()->id]);
        AccountTransactionAuto::where('voucher_no', $data->invoice)->where('voucher_type', 'Sales')->delete();
        $collection = Collection::where('sales_id', $id)->first();

        AccessLog::create([
            'date_time' => Carbon::now(),
            'page' => 'Sales',
            'action' => 'Delete',
            'description' => 'Sales delete invoice no ' . $data->invoice . (!is_null($collection) ? ' Collection delete ' . $collection->payment_no  : ''),
            'user_id' => Auth::user()->id,
        ]);
        if (!is_null($collection)) {
            AccountTransactionAuto::where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->update(['deleted_by' => Auth::user()->id]);
            AccountTransactionAuto::where('voucher_no', $collection->payment_no)->where('voucher_type', 'Collection')->delete();

            $collection->update(['deleted_by' => Auth::user()->id]);
            $collection->delete();
        }

        $data->update(['deleted_by' => Auth::user()->id]);
        $data->delete();

        return response()->json(['status' => 'success']);
    }
}
