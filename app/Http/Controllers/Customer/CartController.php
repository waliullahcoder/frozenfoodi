<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\ProductSku;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Attribute;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function addToCart(Request $request)
    {
        $product = Product::findOrFail($request->id);
        $setting = Setting::first();

        $cart = session()->get('cart');
        if (is_null($cart)) {
            $data = $this->sessionData($request->id, $request->variant_id, $request->quantity);
            $cart = ['product_' . $request->id => $data];
            session()->put('cart', $cart);

            if ($request->ajax()) {
                $cart = session()->get('cart');
                $price = @$product->price->online_price;
                $discount = @$product->price->discount_tk;
                return response()->json([
                    'status' => 'success',
                    'html' => view('layouts.frontend.partial.cart', compact('cart'))->render(),
                    'total_cart_items' => 1,
                    'price' => $price,
                    'discount' => $discount,
                    'total_amount' => $price - $discount,
                    'product_name' => $product->name,
                    'quantity' => $request->quantity,
                    'category' => @$product->category->name
                ]);
            } else {
                return redirect()->route('customer.checkout')->withSuccessMessage('Product Added Successfully!');
            }
        }

        $selector = '#cart-item-' . $request->id . '-v-' . $request->variant_id . '-qty';
        if (isset($cart['product_' . $request->id])) {
            $cart['product_' . $request->id]['qty'] += $request->quantity;
            $quantity = $cart['product_' . $request->id]['qty'] + $request->quantity;
            session()->put('cart', $cart);

            if ($request->ajax()) {
                $cart = session()->get('cart');

                $price = @$product->price->online_price;
                $discount = @$product->price->discount_tk;
                return response()->json([
                    'status' => 'quantity_updated',
                    'html' => view('layouts.frontend.partial.cart', compact('cart'))->render(),
                    'total_cart_items' => count($cart),
                    'price' => $price,
                    'discount' => $discount,
                    'total_amount' => ($price - $discount) * $quantity,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'category' => @$product->category->name
                ]);
            } else {
                return redirect()->route('customer.cart')->withSuccessMessage('Product Added Successfully!');
            }
        }

        $data = $this->sessionData($request->id, $request->variant_id, $request->quantity);
        $cart['product_' . $request->id] = $data;
        session()->put('cart', $cart);

        if ($request->ajax()) {
            $cart = session()->get('cart');
            $price = @$product->price->online_price;
            $discount = @$product->price->discount_tk;
            return response()->json([
                'status' => 'success',
                'html' => view('layouts.frontend.partial.cart', compact('cart'))->render(),
                'total_cart_items' => count($cart),
                'price' => $price,
                'discount' => $discount,
                'total_amount' => ($price - $discount) * $request->quantity,
                'product_name' => $product->name,
                'quantity' => $request->quantity,
                'category' => @$product->category->name
            ]);
        } else {
            return redirect()->route('customer.checkout')->withSuccessMessage('Product Added Successfully!');
        }
    }

    public function updateCart(Request $request)
    {
        $cart = session()->get('cart');
        if (!is_null($request->variant_id)) {
            $query = 'product_' . $request->product_id . '_variant_' . $request->variant_id;
        } else {
            $query = 'product_' . $request->product_id;
        }

        if (isset($cart[$query])) {
            $cart[$query]['qty'] = $request->quantity;
            session()->put('cart', $cart);
            $cart = session()->get('cart');
            $total_cart_price = 0;
            foreach ($cart as $item) {
                $total_cart_price += ($item['price'] - $item['discount_tk']) * $item['qty'];
            }
            $delivery_charge = \App\Models\DeliveryCharge::first();
            $total_with_shipping = $total_cart_price + @$delivery_charge->inside_charge;
            if ($request->ajax()) {
                return response()->json(['status' => 'success', 'query' => $query, 'qty' => $cart[$query]['qty'], 'subtotal' => $cart[$query]['qty'] * ($cart[$query]['price'] - $cart[$query]['discount_tk']), 'product_id' => $request->product_id, 'total_cart_price' => number_format($total_cart_price, 2), 'total_with_shipping' => number_format($total_with_shipping, 2)]);
            }
        }
    }

    protected function sessionData($product_id, $variant_id, $quantity)
    {
        $product = Product::findOrFail($product_id);
        $selected_attr = [];
        if (!is_null($variant_id)) {
            $variant = ProductSku::findOrFail($variant_id);
            $options = json_decode($product->choice_options);
            $selected_options = explode('-', $variant->sku);
            foreach ($options as $option) {
                foreach ($selected_options as $item) {
                    if (in_array($item, $option->values)) {
                        $attribute = Attribute::find($option->attribute_id);
                        $selected_attr[@$attribute->name] = $item;
                    }
                }
            }
        }
        return [
            'product_type' => $product->product_type,
            'product_id' => $product_id,
            'variant_id' => $variant_id,
            'choose_options' => $selected_attr,
            'sku' => @$variant->sku,
            'name' => $product->name,
            'category' => @$product->category->name,
            'price' => @$product->price->online_price ?? @$variant->price,
            'discount_tk' => @$product->price->discount_tk ?? @$variant->discount_tk,
            'slug' => $product->slug,
            'thumbnail' => $product->thumbnail,
            'qty' => $quantity,
        ];
    }

    public function cart()
    {
        return view('customer.cart');
    }

    public function removeFromCart(Request $request)
    {
        $selector = '#cart-item-' . $request->id . '-v-' . $request->variant_id;
        $cart = session()->get('cart');
        if (!is_null($request->variant_id)) {
            if (isset($cart['product_' . $request->id . '_variant_' . $request->variant_id])) {
                unset($cart['product_' . $request->id . '_variant_' . $request->variant_id]);
            }
        } else {
            if (isset($cart['product_' . $request->id])) {
                unset($cart['product_' . $request->id]);
            }
        }
        session()->put('cart', $cart);
        $cart = session()->get('cart');
        $total_cart_price = 0;
        foreach ($cart as $item) {
            $total_cart_price += ($item['price'] - $item['discount_tk']) * $item['qty'];
        }
        return response()->json(['status' => 'success', 'selector' => $selector, 'total_cart_items' => count($cart), 'total_cart_price' => $total_cart_price]);
    }
}
