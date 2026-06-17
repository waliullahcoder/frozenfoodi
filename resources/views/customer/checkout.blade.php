@extends('layouts.frontend.app')
@section('content')
<div class="bg-light">
    <div class="container">
        <div class="breadcrumbs py-3">
            <ul class="items">
                <li class="item home">
                    <a href="{{ Route('frontend.home') }}" title="Go to Home Page">Home</a>
                </li>
                <li class="item">Checkout</li>
            </ul>
        </div>
    </div>
</div>
<section class="pb-4">
    <div class="container">
        <form action="{{ Route('customer.checkout') }}" method="POST">
            @csrf
            <div class="row g-4">
                <div class="col-md-8">
                    <div class="accordion checkout-accordion" id="accordionExample">
                        <div class="accordion-item">
                            <div class="accordion-header" id="headingOne">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                    <div class="step-title">
                                        <span class="step-number">1</span>
                                        <span class="title">Addresses</span>
                                    </div>
                                </button>
                            </div>
                            <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne"
                                data-bs-parent="#accordionExample">
                                <div class="accordion-body p-3">
                                    <div class="content">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label class="form-label mb-1" for="name"><b>Full
                                                        Name</b></label>
                                                <input type="text" id="name" name="name"
                                                    placeholder="Full Name" class="form-control rounded-0"
                                                    value="{{ old('name') }}"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label mb-1" for="phone"><b>Phone
                                                        Number</b></label>
                                                <input type="number" id="phone" name="phone"
                                                    placeholder="Phone Number" class="form-control rounded-0"
                                                    value="{{ old('phone') }}"
                                                    required>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label mb-1" for="address"><b>Address</b> </label>
                                                <textarea name="address" id="address" class="form-control rounded-0" cols="30" rows="2" required
                                                    placeholder="Address">{{ old('address') }}</textarea>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="accordion-item border-top mt-1">
                            <div class="accordion-header" id="headingTwo">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                                    <div class="step-title">
                                        <span class="step-number">2</span>
                                        <span class="title">Payment</span>
                                    </div>
                                </button>
                            </div>
                            <div id="collapseTwo" class="accordion-collapse collapse show"
                                aria-labelledby="headingTwo" data-bs-parent="#accordionExample">
                                <div class="accordion-body p-3">
                                    <div class="content">
                                        <ul class="payment-methods mb-4">
                                            <li>
                                                <div class="pay-wrapper">
                                                    <input id="cash" type="radio" name="payment_method"
                                                        class="payment_method" value="Cash on Delivery" checked>
                                                    <b>Cash on Delivery</b>
                                                    <label class="pay_label" for="cash"></label>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="bg-white border p-3">
                        <div class="cart-detailed-totals">
                            @php
                            $cart_total_price = 0;
                            $delivery_charge = \App\Models\DeliveryCharge::first();
                            $inside_charge = @$delivery_charge->inside_charge;
                            $outside_charge = @$delivery_charge->outside_charge;
                            @endphp
                            @if (is_null($cart) || count($cart) == 0)
                            <h4 class="mb-5 text-gray-600 text-base font-semibold">No products
                                in the cart</h4>
                            @else
                            <table class="table align-middle">
                                <thead class="text-xs text-uppercase">
                                    <tr>
                                        <th class="text-primary">Product</th>
                                        <th class="text-end text-primary">price</th>
                                        <th class="text-end text-primary">Qty</th>
                                        <th class="text-end text-primary">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($cart as $key => $item)
                                    @php
                                    $cart_total_price += $item['price'] * $item['qty'];
                                    @endphp
                                    <tr>
                                        <td>{{ $item['name'] }}</td>
                                        <td class="text-end">
                                            @if ($item['discount_tk'] > 0)
                                            <div class="price-box">
                                                <div class="special-price">
                                                    <span class="price">TK
                                                        {{ number_format($item['price'] - $item['discount_tk']) }}</span>
                                                </div>
                                                <div class="old-price">
                                                    <span class="price">৳{{ number_format($item['price']) }}</span>
                                                </div>
                                            </div>
                                            @else
                                            <span class="price">৳{{ number_format($item['price']) }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">{{ $item['qty'] }}</td>
                                        <td class="text-end">{{ ($item['price'] - $item['discount_tk']) * $item['qty'] }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @endif
                            <div class="group-price pt-3">
                                <div class="d-flex justify-content-between mb-3" id="cart-subtotal-products">
                                    <span class="label text-sm text-primary fw-500">
                                        Subtotal:
                                    </span>
                                    <span class="flex text-sm text-primary fw-500"><span class="font-serif me-1">৳ </span>
                                        <span
                                            class="total_cart_price">{{ number_format($cart_total_price) }}</span></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3" id="cart-subtotal-shipping">
                                    <span class="label text-sm text-primary fw-500">
                                        Delivery Charge:
                                    </span>
                                    <input type="hidden" name="inside_charge" id="inside_charge"
                                        value="{{ $inside_charge }}">
                                    <input type="hidden" name="outside_charge" id="outside_charge"
                                        value="{{ $outside_charge }}">
                                    <span class="flex text-sm text-primary fw-500"><span class="font-serif me-1">৳ </span>
                                        <span
                                            id="charge">{{ number_format($inside_charge) }}</span></span>
                                </div>
                            </div>
                            <div class="d-flex justify-content-between cart-total pt-3 mt-3 border-top">
                                <span class="label text-sm text-primary fw-500">Total</span>
                                <span class="flex text-sm text-primary fw-500"><span class="font-serif me-1">৳ </span>
                                    <span class="total_with_charge"
                                        id="total_with_shipping">{{ number_format($cart_total_price + $inside_charge) }}</span></span>
                            </div>
                        </div>
                        <div class="checkout cart-detailed-actions">
                            <div class="pt-4">
                                <button type="submit" class="btn-primary btn px-5 w-100">Confirm Order</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@push('js')
<script type="text/javascript">
    $(document).ready(function() {
        dataLayer.push({
            ecommerce: null
        }); // Clear the previous ecommerce object.
        dataLayer.push({
            event: "begin_checkout",
            ecommerce: {
                currency: "BDT",
                value: {
                    {
                        $cart_total_price
                    }
                },
                items: [
                    @foreach($cart as $key => $item) {
                        item_id: "{{ $item['product_id'] }}",
                        item_name: "{{ $item['name'] }}",
                        discount: {
                            {
                                $item['discount_tk']
                            }
                        },
                        item_category: "{{ $item['category'] }}",
                        price: {
                            {
                                $item['price']
                            }
                        } - {
                            {
                                $item['discount_tk']
                            }
                        },
                        quantity: {
                            {
                                $item['qty']
                            }
                        }
                    },
                    @endforeach
                ]
            }
        });
    });
</script>
@endpush
