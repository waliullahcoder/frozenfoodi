<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Mail\RegisterMail;
use App\Models\Location;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\ShippingAddress;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class CheckoutController extends Controller
{
    public function checkout()
    {
        if (request()->ajax()) {
            $locations = Location::where('parent_id', request('id'))->orderBy('name')->get();
            return response()->json(['status' => 'success', 'locations' => $locations]);
        }

        $divisions = Location::whereNull('parent_id')->orderBy('name')->get();
        if (Auth::check()) {
            $shipping_address = ShippingAddress::where('user_id', Auth::user()->id)->first();
            if (!is_null($shipping_address)) {
                $selected_district = Location::find($shipping_address->district_id);
                $selected_upozila = Location::find($shipping_address->upozila_id);
            } else {
                $shipping_address = NULL;
                $selected_district = NULL;
                $selected_upozila = NULL;
            }
        } else {
            $shipping_address = NULL;
            $selected_district = NULL;
            $selected_upozila = NULL;
        }
        return view('customer.checkout', compact('divisions', 'shipping_address', 'selected_district', 'selected_upozila'));
    }

    public function invoice()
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

    public function checkoutStore(Request $request)
    {
        $this->validate($request, [
            'payment_method' => 'required',
            'name'      => 'required',
            'phone'     => 'required',
            'address'   => 'required',
        ]);

        $cart = session()->get('cart');
        if (is_array($cart) && count($cart) > 0) {

            DB::transaction(function () use ($request, $cart, &$order) {
                $total_without_discount = 0;
                $total_with_discount = 0;
                $discount = 0;
                foreach ($cart as $item) {
                    $total_without_discount += $item['price'] * $item['qty'];
                    $total_with_discount += ($item['price'] - $item['discount_tk']) * $item['qty'];
                    $discount += $item['discount_tk'] * $item['qty'];
                }

                if (Auth::user()) {
                    $user = Auth::user();
                }

                $shipping_charge = $request->delivery_area == 'outside_city' ? $request->outside_charge : $request->inside_charge;
                $order = Order::create([
                    'company_id' => 1,
                    'order_id' => mt_rand(111111, 999999),
                    'invoice' => $this->invoice(),
                    'customer_id' => $user->id ?? null,
                    'user_name' => $request->name,
                    'user_phone' => $request->phone,
                    'user_email' => $request->email,
                    'shipping_address'      => $request->address,
                    'order_code'            => 'R' . mt_rand(111111, 999999),
                    'shipping_charge'       => $shipping_charge,
                    'shipping_address_id'   => null,
                    'sub_total' => $total_without_discount,
                    'total' => $total_without_discount + $shipping_charge,
                    'discount' => $discount,
                    'paid' => 0,
                    'due' => $total_with_discount + $shipping_charge,
                    'order_type' => 'online',
                    'coupon_id' => NULL,
                    'order_note' => NULL,
                    'payment_method' => $request->payment_method,
                    'date' => date('Y-m-d'),
                    'pending_at' => Carbon::now(),
                ]);

                foreach ($cart as $item) {
                    $product = Product::findOrFail($item['product_id']);
                    $variant = ProductSku::find($item['variant_id']);
                    if (@$variant->discount_tk) {
                        $subtotal = (@$variant->price - @$variant->discount_tk) * $item['qty'];
                    } else {
                        $subtotal = (@$product->price->online_price - @$product->price->discount_tk) * $item['qty'];
                    }
                    OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $item['product_id'],
                        'variant_id' => $item['variant_id'],
                        'choose_options' => json_encode($item['choose_options']),
                        'sku' => $item['sku'],
                        'discount' => @$variant->discount_tk ?? @$product->price->discount_tk,
                        'sale_price' => @$variant->price ?? @$product->price->online_price,
                        'subtotal' => $subtotal,
                        'quantity' => $item['qty'],
                    ]);
                }
                session()->forget('cart');
            });
            return redirect()->route('customer.thank-you', $order->invoice);
        } else {
            return redirect()->route('frontend.home')->withErrors('Please add some product into cart!');
        }
    }

    public function thankYou($invoice)
    {
        $order = Order::with('products')->where('invoice', $invoice)->first();
        return view('customer.thank_you', compact('order'));
    }
}
