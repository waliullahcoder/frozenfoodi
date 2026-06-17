<div class="st-minicart-inner">
    <div class="block-minicart">
        <div class="minicart-header">
            <div>
                <strong class="text text-dark">
                    <span>Your cart</span>
                </strong>
                <span class="items-total ms-2">
                    <span class="count cart_count">{{ is_array($cart) ? count($cart) : 0 }}</span>
                    <span>Items</span>
                </span>
            </div>
            <a class="action closecart text-primary d-lg-none d-inline-flex cart-toggler" href="javascript:void(0)"
                title="close cart">
                <svg version="1.1" xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 1024 1024">
                    <g id="icomoon-ignore">
                    </g>
                    <path fill="currentColor"
                        d="M655.539 512.042l243.942 243.942c15.847 15.847 15.847 41.578 0 57.425l-86.077 86.077c-15.847 15.847-41.536 15.847-57.425 0l-243.979-243.942-243.979 243.942c-15.847 15.847-41.536 15.847-57.383 0l-86.114-86.077c-15.847-15.847-15.847-41.536 0-57.425l243.979-243.942-243.979-243.979c-15.847-15.847-15.847-41.578 0-57.425l86.156-86.077c15.847-15.847 41.536-15.847 57.383 0l243.942 243.979 243.979-243.979c15.847-15.847 41.536-15.847 57.425 0l86.077 86.114c15.847 15.847 15.847 41.536 0 57.425l-243.942 243.942z">
                    </path>
                </svg>
            </a>
            <a class="action viewcart text-primary d-lg-block d-none" href="{{ Route('customer.cart') }}"
                title="View and edit cart">
                <svg version="1.1" xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 448 448">
                    <g id="icomoon-ignore">
                    </g>
                    <path fill="currentColor"
                        d="M352 232v80c0 39.75-32.25 72-72 72h-208c-39.75 0-72-32.25-72-72v-208c0-39.75 32.25-72 72-72h176c4.5 0 8 3.5 8 8v16c0 4.5-3.5 8-8 8h-176c-22 0-40 18-40 40v208c0 22 18 40 40 40h208c22 0 40-18 40-40v-80c0-4.5 3.5-8 8-8h16c4.5 0 8 3.5 8 8zM448 16v128c0 8.75-7.25 16-16 16-4.25 0-8.25-1.75-11.25-4.75l-44-44-163 163c-1.5 1.5-3.75 2.5-5.75 2.5s-4.25-1-5.75-2.5l-28.5-28.5c-1.5-1.5-2.5-3.75-2.5-5.75s1-4.25 2.5-5.75l163-163-44-44c-3-3-4.75-7-4.75-11.25 0-8.75 7.25-16 16-16h128c8.75 0 16 7.25 16 16z">
                    </path>
                </svg>
            </a>
        </div>

        <div class="minicart-content mCustomScrollbar">
            <div class="minicart-items-wrapper">
                <ul class="minicart-items">
                    @php
                        $cart_total_price = 0;
                    @endphp
                    @if (is_array($cart))
                        @foreach ($cart as $key => $item)
                            @php
                                $cart_total_price += ($item['price'] - $item['discount_tk']) * $item['qty'];
                            @endphp

                            <input type="hidden" id="popsubtotal-product_{{$item['product_id']}}" value="{{ ($item['price'] - $item['discount_tk']) * $item['qty'] }}">
                            <input type="hidden" id="poppage_discount_{{$item['product_id']}}" value="{{ $item['discount_tk'] }}">
                            <input type="hidden" id="poppage_price_{{$item['product_id']}}" value="{{ $item['price'] }}">
                            <input type="hidden" id="poppage_cat_{{$item['product_id']}}" value="{{ $item['category'] }}">
                            <input type="hidden" id="poppage_product_name_{{$item['product_id']}}" value="{{ $item['name'] }}">
                            <li class="minicart-item"
                                id="cart-item-{{ $item['product_id'] . '-v-' . $item['variant_id'] }}">
                                <div class="minicart-item-inner">
                                    <div class="minicart-item-left">
                                        <a class="minicart-item-photo"
                                            href="{{ Route('frontend.single-product', $item['slug']) }}"
                                            title="{{ $item['name'] }}">
                                            <div class="ratio ratio-1x1" style="width: 75px;">
                                                <img class="fit-cover"
                                                    src="{{ asset(file_exists($item['thumbnail']) ? $item['thumbnail'] : @$setting->placeholder) }}"
                                                    alt="{{ $item['name'] }}">
                                            </div>
                                        </a>
                                        <div class="cart-actions">
                                            <a href="javascript:void(0)" class="action pop-delete" title="Remove item"
                                                data-id="{{ $item['product_id'] }}"
                                                data-variant="{{ $item['variant_id'] }}">
                                                <i class="far fa-times"></i>
                                            </a>
                                            <a class="action edit"
                                                href="{{ Route('frontend.single-product', $item['slug']) }}"
                                                title="Edit item">
                                                <i class="fas fa-pencil-alt" style="font-size: 80%;"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="minicart-item-details">
                                        <div class="product-name">
                                            <a
                                                href="{{ Route('frontend.single-product', $item['slug']) }}">{{ $item['name'] }}</a>
                                        </div>
                                        <div>
                                            @foreach ($item['choose_options'] as $key => $option)
                                                {{ $key }} : {{ $option }},
                                                &nbsp;
                                            @endforeach
                                        </div>
                                        @if ($item['discount_tk'] > 0)
                                            <div class="price-box"><span class="special-price">
                                                    <span class="price">TK
                                                        {{ number_format($item['price'] - $item['discount_tk'], 2, '.') }}</span>
                                                </span>
                                                <span class="old-price">
                                                    <span class="price">TK
                                                        {{ number_format($item['price'], 2, '.') }}</span>
                                                </span>
                                            </div>
                                        @else
                                            <div class="price-box"><span class="special-price">
                                                    <span class="price">TK
                                                        {{ number_format($item['price'], 2, '.') }}</span>
                                                </span></div>
                                        @endif
                                    </div>
                                    <div class="minicart-item-actions">
                                        <div class="details-qty qty">
                                            <label class="label"
                                                for="cart-item-{{ $item['product_id'] . $item['variant_id'] }}-qty">Qty</label>
                                            <div>
                                                <div class="cart-quantity">
                                                    <div class="wg-quantity">
                                                        <span class="btn-quantity minus-btn"
                                                            data-id="{{ $item['product_id'] }}"
                                                            data-variant="{{ $item['variant_id'] }}">
                                                            <svg class="d-inline-block" width="9" height="1"
                                                                viewBox="0 0 9 1" fill="currentColor">
                                                                <path
                                                                    d="M9 1H5.14286H3.85714H0V1.50201e-05H3.85714L5.14286 0L9 1.50201e-05V1Z">
                                                                </path>
                                                            </svg>
                                                        </span>
                                                        <input type="text" class="item-qty cart-item-qty"
                                                            name="number" id="header-{{ $key }}"
                                                            value="{{ $item['qty'] }}">
                                                        <span class="btn-quantity plus-btn"
                                                            data-id="{{ $item['product_id'] }}"
                                                            data-variant="{{ $item['variant_id'] }}">
                                                            <svg class="d-inline-block" width="9" height="9"
                                                                viewBox="0 0 9 9" fill="currentColor">
                                                                <path
                                                                    d="M9 5.14286H5.14286V9H3.85714V5.14286H0V3.85714H3.85714V0H5.14286V3.85714H9V5.14286Z">
                                                                </path>
                                                            </svg>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    @endif
                </ul>
            </div>
        </div>
        <div class="minicart-total">
            <div class="subtotal border-bottom pb-2 mb-3">
                <span class="label">
                    <span>Cart Subtotal</span>
                </span>
                <span class="price">Tk. <span
                        class="total_cart_price">{{ number_format($cart_total_price, 2) }}</span></span>
            </div>
            <div class="actions mt-2 d-flex justify-content-center gap-3">
                <a class="action btn btn-sm btn-primary px-3" href="{{ Route('customer.cart') }}"
                    title="Go to Cart">
                    <span class="me-1">
                        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 448 448">
                            <g id="icomoon-ignore">
                            </g>
                            <path fill="currentColor"
                                d="M352 232v80c0 39.75-32.25 72-72 72h-208c-39.75 0-72-32.25-72-72v-208c0-39.75 32.25-72 72-72h176c4.5 0 8 3.5 8 8v16c0 4.5-3.5 8-8 8h-176c-22 0-40 18-40 40v208c0 22 18 40 40 40h208c22 0 40-18 40-40v-80c0-4.5 3.5-8 8-8h16c4.5 0 8 3.5 8 8zM448 16v128c0 8.75-7.25 16-16 16-4.25 0-8.25-1.75-11.25-4.75l-44-44-163 163c-1.5 1.5-3.75 2.5-5.75 2.5s-4.25-1-5.75-2.5l-28.5-28.5c-1.5-1.5-2.5-3.75-2.5-5.75s1-4.25 2.5-5.75l163-163-44-44c-3-3-4.75-7-4.75-11.25 0-8.75 7.25-16 16-16h128c8.75 0 16 7.25 16 16z">
                            </path>
                        </svg>
                    </span>
                    <span>Go to Cart</span>
                </a>
                <a class="action btn btn-sm btn-secondary px-3" href="{{ Route('customer.checkout') }}"
                    title="Go to Checkout">
                    <span class="me-1">
                        <svg version="1.1" xmlns="http://www.w3.org/2000/svg" height="16" viewBox="0 0 448 448">
                            <g id="icomoon-ignore">
                            </g>
                            <path fill="currentColor"
                                d="M352 232v80c0 39.75-32.25 72-72 72h-208c-39.75 0-72-32.25-72-72v-208c0-39.75 32.25-72 72-72h176c4.5 0 8 3.5 8 8v16c0 4.5-3.5 8-8 8h-176c-22 0-40 18-40 40v208c0 22 18 40 40 40h208c22 0 40-18 40-40v-80c0-4.5 3.5-8 8-8h16c4.5 0 8 3.5 8 8zM448 16v128c0 8.75-7.25 16-16 16-4.25 0-8.25-1.75-11.25-4.75l-44-44-163 163c-1.5 1.5-3.75 2.5-5.75 2.5s-4.25-1-5.75-2.5l-28.5-28.5c-1.5-1.5-2.5-3.75-2.5-5.75s1-4.25 2.5-5.75l163-163-44-44c-3-3-4.75-7-4.75-11.25 0-8.75 7.25-16 16-16h128c8.75 0 16 7.25 16 16z">
                            </path>
                        </svg>
                    </span>
                    <span>Checkout</span>
                </a>
            </div>
        </div>
    </div>
</div>
