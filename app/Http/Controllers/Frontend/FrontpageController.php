<?php

namespace App\Http\Controllers\Frontend;

use App\HelperClass;
use App\Models\Page;
use App\Models\Slider;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\About;
use App\Models\Campaign;
use App\Models\Contact;
use App\Models\Order;
use App\Models\OrderPackage;
use App\Models\OrderProduct;
use App\Models\SocialWork;
use App\Models\StaticSiteItem;
use Carbon\Carbon;
use DateTime;
use Excel;
use Illuminate\Support\Facades\DB;
use Exception;
use Session;

class FrontpageController extends Controller
{
    public function home()
    {
        $sliders = Slider::where('status', 1)->get();
        $trending_products = Product::where('trending', 1)->where('status', 1)->orderBy('serial', 'asc')->get();
        return view('frontend.home', compact('sliders', 'trending_products'));
    }

    public function Collections()
    {
        $categories = Category::root()->where('status', 1)->where('show_frontend', 1)->orderBy('name', 'asc')->get();
        return view('frontend.collections', compact('categories'));
    }

    public function AboutUs()
    {
        $site_items = StaticSiteItem::latest()->first();
        $about = About::latest('updated_at')->first();
        $social_works = SocialWork::where('status', true)->latest('serial')->get();

        return view('frontend.about', compact('about', 'site_items', 'social_works'));
    }

    public function ContactUs($slug = NULL)
    {
        if (!is_null($slug)) {
            $product_id = Product::where('slug', $slug)->first()->id;
        } else {
            $product_id = NULL;
        }
        $product = Product::where('slug', $slug)->first();
        $contact = Contact::latest('updated_at')->first();
        return view('frontend.contact', compact('contact', 'product_id'));
    }

    public function products(Request $request, $slug = NULL)
    {
        if ($request->ajax() && $request->show_more == 1) {
            $query = Product::where('status', 1)->where('show_on_website', 1)->where('category_id', $request->category_id);
            $sort = explode('-', $request->sort);
            if ($request->sort != 'price-asc' && $request->sort != 'price-desc') {
                $query->orderBy($sort[0], $sort[1]);
            } elseif ($request->sort == 'price-asc' || $request->sort == 'price-desc') {
                $query->leftJoin('product_prices', 'product_prices.product_id', 'products.id')
                    ->orderBy('product_prices.online_price', $sort[1]);
            }
            $count = $query->count();
            $total_show = $request->showed + $request->show;
            $query->limit($total_show);
            $products = $query->get();
            $showed = count($products);
            $html = '';
            foreach ($products as $key => $product) {
                $html .= '<div
                    class="product-showcase card card-' . ($key + 1) . ' border border-solid border-slate-300 hover:shadow-lg rounded-md hover:scale-125 relative bg-white hover:z-10 h-full">
                    <div class="before:content-[] before:pt-[100%] before:block relative image-area">
                        <a href="' . Route('frontend.single-product', $product->slug) . '">
                            <img class="w-full rounded-md absolute inset-0 h-full object-cover"
                                src="' . (file_exists($product->thumbnail) ? asset($product->thumbnail) : asset('frontend/assets/images/default/no_image2.png')) . '" alt="product">
                        </a>
                    </div>
                    <p class="p-4 font-normal leading-5 text-slate-600 text-center overflow-hidden">
                        <a href="' . Route('frontend.single-product', $product->slug) . '">' . $product->name . '</a>
                    </p>
                </div>';
            }
            return response()->json(['status' => 'success', 'html' => $html, 'count' => $count, 'showed' => $showed]);
        }

        if ($request->ajax()) {
            $query = Product::where('status', 1)->where('show_on_website', 1)->where('category_id', $request->category_id);
            $sort = explode('-', $request->sort);
            if ($request->sort != 'price-asc' && $request->sort != 'price-desc') {
                $query->orderBy($sort[0], $sort[1]);
            } elseif ($request->sort == 'price-asc' || $request->sort == 'price-desc') {
                $query->leftJoin('product_prices', 'product_prices.product_id', 'products.id')
                    ->orderBy('product_prices.online_price', $sort[1]);
            }
            $count = $query->count();
            if ($request->show != 'all') {
                $query->limit($request->show);
            }
            $products = $query->get();
            $showed = count($products);
            $html = '';
            foreach ($products as $key => $product) {
                $html .= '<div
                    class="product-showcase card card-' . ($key + 1) . ' border border-solid border-slate-300 hover:shadow-lg rounded-md hover:scale-125 relative bg-white hover:z-10 h-full">
                    <div class="before:content-[] before:pt-[100%] before:block relative image-area">
                        <a href="' . Route('frontend.single-product', $product->slug) . '">
                            <img class="w-full rounded-md absolute inset-0 h-full object-cover"
                                src="' . (file_exists($product->thumbnail) ? asset($product->thumbnail) : asset('frontend/assets/images/default/no_image2.png')) . '" alt="product">
                        </a>
                    </div>
                    <p class="p-4 font-normal leading-5 text-slate-600 text-center overflow-hidden">
                        <a href="' . Route('frontend.single-product', $product->slug) . '">' . $product->name . '</a>
                    </p>
                </div>';
            }
            return response()->json(['status' => 'success', 'html' => $html, 'count' => $count, 'showed' => $showed]);
        }

        if (!is_null($slug)) {
            $category = Category::with('children')->where('slug', $slug)->first();
            $query = Product::with(['price', 'sku'])->where('status', 1)->where('show_on_website', 1)->where(function ($query) use ($category) {
                $childIds = $category->children->pluck('id')->toArray();
                $query->where('category_id', $category->id)->orWhereIn('category_id', $childIds);
            });
            if ($request->min_price || $max_price = $request->max_price) {
                $min_price = $request->min_price;
                $max_price = $request->max_price;
                $query->where(function ($q) use ($min_price, $max_price) {
                    $q->whereHas('price', function ($qq) use ($min_price, $max_price) {
                        $qq->where('sale_price', '>=', $min_price)
                            ->where('sale_price', '<=', $max_price);
                    })->orWhereHas('sku', function ($qq) use ($min_price, $max_price) {
                        $qq->where('price', '>=', $min_price)
                            ->where('price', '<=', $max_price);
                    });
                });
            }
            $products = $query->orderBy('id', 'desc')->paginate(8);
        } else {
            $category = NULL;
            $query = Product::with(['price', 'sku'])->where('status', 1);
            if ($request->min_price || $max_price = $request->max_price) {
                $min_price = $request->min_price;
                $max_price = $request->max_price;
                $query->where(function ($q) use ($min_price, $max_price) {
                    $q->whereHas('price', function ($qq) use ($min_price, $max_price) {
                        $qq->where('sale_price', '>=', $min_price)
                            ->where('sale_price', '<=', $max_price);
                    })->orWhereHas('sku', function ($qq) use ($min_price, $max_price) {
                        $qq->where('price', '>=', $min_price)
                            ->where('price', '<=', $max_price);
                    });
                });
            }

            if ($request->has('attribute')) {
                $attribute = $request->attribute;
                $query->where(function ($query) use ($attribute) {
                    foreach ($attribute as $key => $value) {
                        $str = '"' . $value . '"';
                        $query->orWhere('choice_options', 'like', '%' . $str . '%');
                    }
                });
            }
            $products = $query->where('show_on_website', 1)->orderBy('id', 'desc')->paginate(8);
        }
        return view('frontend.products', compact('products', 'category'));
    }

    public function search(Request $request)
    {
        $search_string = $request->search;
        $products = Product::where('status', 1)->where('show_on_website', 1)->where('name', 'LIKE', '%' . $search_string . '%')->orWhere('slug', 'LIKE', '%' . $search_string . '%')->orderBy('id', 'desc')->paginate(8);
        return view('frontend.products', compact('products', 'search_string'));
    }

    public function ajaxSearch(Request $request)
    {
        $query = $request->search;
        $products_query = Product::where('status', 1)->where('show_on_website', 1);

        $products_query = $products_query->where(function ($q) use ($query) {
            foreach (explode(' ', trim($query)) as $word) {
                $q->where('name', 'like', '%' . $word . '%')
                    ->orWhereHas('sku', function ($q) use ($word) {
                        $q->where('sku', 'like', '%' . $word . '%');
                    });
            }
        });
        $case1 = $query . '%';
        $case2 = '%' . $query . '%';
        $products_query->orderByRaw("CASE
                WHEN name LIKE '$case1' THEN 1
                WHEN name LIKE '$case2' THEN 2
                ELSE 3
                END");
        $products = $products_query->limit(4)->get();
        if (sizeof($products) > 0) {
            return view('frontend.partials.search_content', compact('products'));
        }
        return '0';
    }

    public static function stock($product_id)
    {
        $liftings = DB::table('view_liftings')->where('product_id', $product_id)->sum('qty');
        $lifting_returns = DB::table('view_lifting_returns')->where('product_id', $product_id)->sum('qty');
        $sales = DB::table('view_sales')->where('product_id', $product_id)->sum('qty');
        $sales_returns = DB::table('view_sales_returns')->where('product_id', $product_id)->sum('qty');
        $online_sales = DB::table('view_online_sales')->where('is_stock', 1)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('qty');
        $returnedSales = DB::table('view_online_sales')->where('is_stock', 1)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('return_quantity');
        $online_sales_damaged = DB::table('view_online_sales')->where('is_stock', 1)->whereIn('status', ['On Route', 'Delivered', 'Collected', 'Returned'])->where('product_id', $product_id)->sum('damaged_qty');

        return $liftings + $sales_returns - $lifting_returns - $sales - $online_sales - $online_sales_damaged + $returnedSales;
    }

    public function singleProduct($slug)
    {
        $related_products = collect(array());
        $shareComponent = NULL;

        $product = Product::with(['category', 'price', 'sku'])->where('slug', $slug)->where('status', 1)->first();
        if ($product) {
            $related_products = Product::with(['price'])->whereNotIn('id', [@$product->id])->where(function ($query) use ($product) {
                $query->where('vendor_id', @$product->vendor_id)
                    ->orWhere('category_id', @$product->category_id);
            })->where('status', 1)->where('show_on_website', 1)->inRandomOrder()->limit(16)->get();

            // Share Product
            $shareComponent = \Share::page(Route('frontend.single-product', @$product->slug), @$product->name)
                ->facebook()
                ->twitter()
                ->linkedin()
                ->telegram()
                ->whatsapp();
        } else {
            throw new Exception();
        }

        return view('frontend.single_product', compact('product', 'related_products', 'shareComponent'));
    }

    public function viewProduct(Request $request)
    {
        $shareComponent = NULL;
        $product = Product::with(['category', 'price', 'sku'])->findOrFail($request->id);
        if ($product) {
            // Share Product
            $shareComponent = \Share::page(Route('frontend.single-product', @$product->slug), @$product->name)
                ->facebook()
                ->twitter()
                ->linkedin()
                ->telegram()
                ->whatsapp();
        }
        return view('layouts.frontend.partial.modal_body', compact('product', 'shareComponent'))->render();
    }

    public function getVariantPrice(Request $request)
    {
        $product = Product::find($request->id);
        $quantity = $request->quantity;
        if ($product->product_type == 'Fashion') {
            $str = '';
            if (json_decode($product->choice_options) != null) {
                foreach (json_decode($product->choice_options) as $key => $choice) {
                    if ($key > 0) {
                        $str .= '-';
                    }
                    $str .= str_replace(' ', '', $request['attribute_id_' . $choice->attribute_id]);
                }
            }
            $variant = $product->sku->where('sku', $str)->first();
            $price = $variant->price;
            $discount_tk = $variant->discount_tk;
            $stock = HelperClass::stock($variant->id, 'Fashion');
        } else {
            $stock = HelperClass::stock($request->id, 'Consumer');
        }
        if ($quantity > $stock) {
            $quantity = $stock;
        }

        $data = array(
            'regular_price' => number_format($price, 2, '.'),
            'sale_price' => $discount_tk > 0 ? number_format($price - $discount_tk, 2, '.') : NULL,
            'discount_tk' => number_format($discount_tk, 2, '.'),
            'stock' => $stock,
            'variation' => $str,
            'variant_id' => @$variant->id,
            'sku' => @$variant->sku,
            'quantity' => $quantity,
        );
        return $data;
    }

    public function page($slug)
    {
        $page = Page::where('slug', $slug)->first();
        return view('frontend.page', compact('page'));
    }

    public function campaign(Request $request, string $slug)
    {
        if ($request->ajax()) {
            $data = OrderPackage::findOrFail($request->order_package_id);
            $subtotal = ($data->amount - $data->discount) * $request->qty;
            $net_amount = $subtotal + $data->shipping_charge;
            return response()->json(['status' => 'success', 'data' => $data, 'subtotal' => $subtotal, 'net_amount' => $net_amount]);
        }

        $data = Campaign::with(['packages', 'list', 'reviews'])->where('slug', $slug)->where('status', 1)->first();
        return view('frontend.campaign', compact('data'));
    }

    public function packageCheckout(Request $request, string $slug)
    {
        $data = OrderPackage::where('slug', $slug)->first();
        return view('frontend.campaign_checkout', compact('data'));
    }

    public function getOrderNo()
    {
        $first = date('Y-m-01');
        $last = new Carbon('last day of this month');
        $order = Order::withTrashed()->select(['invoice'])->whereDate('created_at', '>=', $first)->whereDate('created_at', '<=', $last)->orderBy('id', 'desc')->first();
        if ($order) {
            $trim = str_replace("STOS", '', $order->invoice);
            $orderPrefix = (int)$trim + 1;
            $invoice = "STOS" . $orderPrefix;
        } else {
            $invoice = "STOS" . date('Y') . date('m') . '0001';
        }
        return $invoice;
    }

    public function packageOrder(Request $request)
    {
        $request->validate([
            'user_name' => 'required',
            'user_phone' => 'required',
            'shipping_address' => 'required',
        ]);

        DB::transaction(function () use ($request, &$data) {
            $invoice = $this->getOrderNo();
            $delivery_date = new DateTime();
            $delivery_date->modify('+72 hours');
            $order_package = OrderPackage::findOrFail($request->order_package_id);
            $qty = $request->qty;
            $subtotal = $order_package->amount * $qty;
            $discount = $order_package->discount > 0 ? $order_package->discount * $qty : 0;

            $data = Order::create([
                'company_id' => 1,
                'order_package_id' => $request->order_package_id,
                'invoice' => $invoice,
                'order_code' => 'R' . mt_rand(111111, 999999),
                'user_name' => $request->user_name,
                'user_phone' => $request->user_phone,
                'shipping_address' => $request->shipping_address,
                'shipping_charge' => $order_package->shipping_charge,
                'sub_total' => $subtotal + $discount,
                'total' => $subtotal + $discount + $order_package->shipping_charge,
                'discount' => $discount,
                'paid' => 0,
                'due' => $subtotal + $order_package->shipping_charge,
                'order_type' => 'online',
                'status' => 'Pending',
                'coupon_id' => NULL,
                'order_note' => NULL,
                'payment_method' => 'COD',
                'order_note' => $request->remarks,
                'date' => date('Y-m-d'),
                'potential_delivery_date' => $delivery_date,
                'pending_at' => Carbon::now(),
                'created_by' => 0,
            ]);

            foreach ($order_package->list as $item) {
                if ($order_package->discount > 0) {
                    $discount = ($order_package->discount / $order_package->amount) * $item->amount;
                    $discount = $discount * $qty;
                } else {
                    $discount = 0;
                }

                OrderProduct::create([
                    'order_id' => $data->id,
                    'product_id' => $item->product_id,
                    'discount' => $discount,
                    'sale_price' => $item->rate,
                    'subtotal' => $item->amount * $qty,
                    'quantity' => $item->qty * $qty,
                ]);
            }
        });

        return redirect()->route('frontend.thank-you', $data->id);
    }

    public function thankYou(Request $request, $id)
    {
        $data = Order::find($id);
        return view('frontend.checkout_thankyou', compact('data'));
    }
}
