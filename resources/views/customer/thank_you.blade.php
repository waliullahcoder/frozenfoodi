<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>Thank You for your purchase</title>
    <link rel="shortcut icon"
        href="{{ asset(file_exists(@$setting->favicon) ? @$setting->favicon : 'frontend/assets/images/logo/favicon.webp') }}"
        type="image/x-icon">
    @include('layouts.frontend.partial.styles')
    
    <!-- Google Tag Manager -->
    <script>
        (function(w, d, s, l, i) {
            w[l] = w[l] || [];
            w[l].push({
                'gtm.start': new Date().getTime(),
                event: 'gtm.js'
            });
            var f = d.getElementsByTagName(s)[0],
                j = d.createElement(s),
                dl = l != 'dataLayer' ? '&l=' + l : '';
            j.async = true;
            j.src =
                'https://www.googletagmanager.com/gtm.js?id=' + i + dl;
            f.parentNode.insertBefore(j, f);
        })(window, document, 'script', 'dataLayer', 'GTM-P28K7SWW');
    </script>
    <!-- End Google Tag Manager -->
</head>

<body>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-P28K7SWW" height="0" width="0"
            style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <header class="checkout__header">
        <div class="container">
            <div class="checkout__header_wrapper">
                <a href="{{ Route('frontend.home') }}">
                    <img src="{{ asset(file_exists(@$setting->logo) ? @$setting->logo : 'frontend/assets/images/logo/logo.webp') }}"
                        height="50" alt="Logo">
                </a>
                <a id="cart-link" aria-label="Cart" href="{{ Route('customer.cart') }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 14 14" focusable="false" aria-hidden="true"
                        class="cart__icon">
                        <path
                            d="M2.675 10.037 3.072 4.2h7.856l.397 5.837A2.4 2.4 0 0 1 8.932 12.6H5.069a2.4 2.4 0 0 1-2.394-2.563">
                        </path>
                        <path d="M4.9 3.5a2.1 2.1 0 1 1 4.2 0v1.4a2.1 2.1 0 0 1-4.2 0z"></path>
                    </svg>
                </a>
            </div>
        </div>
    </header>
    <!-- End Header -->

    <div class="checkout__section">
        <div class="container">
            <div class="row g-0">
                <div class="col-lg-6">
                    <div class="checkout__wrapper">
                        <main class="checkout__body">
                            <div class="thank__header">
                                <div class="thank__check">
                                    <i class="fal fa-check"></i>
                                </div>
                                <div class="thank__heading">
                                    <span class="order-number">
                                        Order #{{ $order->invoice }}
                                    </span>
                                    <h2 class="thank__title">
                                        Thank you, {{ $order->name }}!
                                    </h2>
                                </div>
                            </div>
                            <div class="content-box">
                                <h5 class="content-box__title">Order details</h5>
                                <div class="content-box__row row g-3">
                                    <div class="col-md-6">
                                        <div class="text-container">
                                            <h3 class="heading-3">Contact information</h3>
                                            <p>{{ $order->phone }}</p>
                                            <h3 class="heading-3">Shipping address</h3>
                                            <address class="address">
                                                {{ $order->name }}
                                                <br>
                                                {{ $order->shipping_address }}
                                                <br>
                                                {{ $order->city }}
                                            </address>
                                            <h3 class="heading-3">Shipping method</h3>
                                            <p>{{ $order->shipping_method }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-container">
                                            <h3 class="heading-3">Payment method</h3>
                                            <ul class="payment-method-list" role="list">
                                                <li class="payment-method-list__item">
                                                    <span
                                                        class="payment-method-list__item__info">{{ $order->payment_method }}</span>
                                                    <span class="payment-method-list__item__amount emphasis"> -
                                                        ৳{{ number_format($order->total) }}</span>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-lg-block d-none">
                                <div class="step__footer">
                                    <p class="step__footer__info">
                                        Need help? <a href="{{ Route('frontend.contact') }}" class="text__link">Contact
                                            us</a>
                                    </p>
                                    <a href="{{ Route('frontend.home') }}" class="button btn btn-dark">Continue
                                        shopping</a>
                                </div>
                            </div>
                        </main>
                        <footer class="checkout__footer d-lg-block d-none">
                            <ul class="footer__links">
                                @if ($menus->where('position', 'Other')->first())
                                    @foreach ($menus->where('position', 'Other')->first()->items as $item)
                                        <li><a class="footer__link link"
                                                href="{{ ($item->custom_link ? $item->custom_link : '') . ($item->category ? Route('frontend.category', @$item->category->slug) : '') . ($item->page ? Route('frontend.page', @$item->page->slug) : '') }}">{{ $item->custom_name ?? (@$item->category->name ?? @$item->page->name) }}</a>
                                        </li>
                                    @endforeach
                                @endif
                            </ul>
                        </footer>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="cart__summary">
                        <div class="checkout__products">
                            @foreach ($order->products as $item)
                                <div class="checkout__item">
                                    <div class="checkout__item_img">
                                        <img src="{{ asset(file_exists(@$item->product->thumbnail) ? @$item->product->thumbnail : @$setting->placeholder) }}"
                                            width="64" height="64" alt="{{ @$item->product->name }}">
                                        <span class="checkout__item_count">{{ number_format($item->quantity) }}</span>
                                    </div>
                                    <div class="checkout__item_desc">
                                        <p class="mb-1 ">{{ @$item->product->name }}</p>
                                        <div class="product__variant_info">
                                            <dl>
                                                <div class="product-option">
                                                    @if ($item->regular_price > $item->sale_price)
                                                        <del class="text-muted">৳
                                                            {{ $item->regular_price }}</del>
                                                    @endif
                                                    <dt class="text-black"><b>৳ {{ $item->sale_price }}</b></dt>
                                                </div>
                                            </dl>
                                        </div>
                                    </div>
                                    <div class="checkout__item_price">
                                        <span class="price price--end d-block">
                                            ৳ {{ number_format($item->subtotal, 2) }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="checkout__summary">
                            <div class="checkout__pricing pt-3">
                                <div class="checkout__pricing_item">
                                    <div class="checkout__item_label">Subtotal •
                                        <span class="cart_total_qty">{{ $order->products->sum('quantity') }}</span>
                                        items
                                    </div>
                                    <div class="checkout__item_amount">
                                        ৳ <span id="total_amount">{{ number_format($order->sub_total, 2) }}</span>
                                    </div>
                                </div>
                                <div class="checkout__pricing_item">
                                    <div class="checkout__item_label">Shipping</div>
                                    <div class="checkout__item_amount">৳ <span
                                            id="shipping_charge">{{ number_format($order->shipping_charge, 2) }}</span>
                                    </div>
                                </div>
                                <div class="checkout__pricing_item pt-4">
                                    <div class="checkout__item_label total_label">
                                        <div class="mb-0 h3">Total</div>
                                    </div>
                                    <div class="checkout__item_amount">
                                        <div class="loading__spinner hidden" id="shipping_loader">
                                            <svg aria-hidden="true" focusable="false" class="spinner"
                                                viewBox="0 0 66 66" xmlns="http://www.w3.org/2000/svg">
                                                <circle class="path" fill="none" stroke-width="6"
                                                    cx="33" cy="33" r="30"></circle>
                                            </svg>
                                        </div>
                                        <div class="text-xs light">BDT</div>
                                        <div class="h3 mb-0">
                                            ৳ <span id="net_amount">{{ number_format($order->total, 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                                {{-- <p class="light">Including ৳ 517.83 in taxes</p> --}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <footer class="checkout__footer d-lg-none">
                <div class="step__footer">
                    <p class="step__footer__info">
                        Need help? <a href="{{ Route('frontend.contact') }}">Contact us</a>
                    </p>
                    <a href="{{ Route('frontend.home') }}" class="button btn btn-dark">Continue
                        shopping</a>
                </div>
            </footer>
        </div>
    </div>
    <!-- End Checkout -->

    <script type="text/javascript">    
        dataLayer.push({ ecommerce: null });  // Clear the previous ecommerce object.
        dataLayer.push({
        event: "purchase",
        ecommerce: {
            currency: "BDT",
            transaction_id: '{{ $order->invoice }}',
            value: {{ $order->sub_total }},
            shipping: {{ $order->shipping_charge }},
            name: '{{ $order->user_name }}',
            phone: '{{ $order->user_phone }}',
            email: '{{ $order->user_email }}',
            address: '{{ $order->shipping_address }}',
            items: [
                    @foreach ($order->products as $item)
                        {
                            item_id: "{{ $item->product_id }}",
                            item_name: "{{ @$item->product->name }}",
                            discount: {{ $item->regular_price ? $item->regular_price - $item->sale_price : 0 }},
                            item_category: "{{ $item->product->category->name }}",
                            price: {{ $item->sale_price }},
                            quantity: {{ $item->quantity }}
                        },
                    @endforeach
                ]
            }
        });
    </script>
</body>

</html>
