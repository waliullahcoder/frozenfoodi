<?php

use App\Http\Controllers\Admin\ClientMessageController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Frontend\FrontpageController;
use App\Http\Controllers\Admin\SubscriptionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

Route::get('/sso-login', function (Request $request) {
    try {
        $decoded = base64_decode(urldecode($request->token));

        [$payload, $signature] = explode('|', $decoded, 2);

        $expected = hash_hmac('sha256', $payload, config('services.sso.secret'));

        if (!hash_equals($expected, $signature)) {
            abort(403, 'Invalid signature');
        }

        $data = json_decode($payload, true);

        if (!$data || !isset($data['phone'], $data['time'])) {
            abort(403, 'Invalid payload');
        }

        // if (time() - $data['time'] > 300) {
        //     abort(403, 'Token expired');
        // }

        $user = User::where('phone', $data['phone'])->first();

        if (!$user) {
            abort(403, 'User not found');
        }

        Auth::login($user);

        return redirect()->route('admin.dashboard');

    } catch (\Exception $e) {
        abort(403, 'Invalid token');
    }
});

Route::group(['as' => 'frontend.'], function () {
    route::get('/', [FrontpageController::class, 'home'])->name('home');
    Route::get('/collections', [FrontpageController::class, 'Collections'])->name('collections');
    Route::get('/about', [FrontpageController::class, 'AboutUs'])->name('about');
    Route::get('/contact/{slug?}', [FrontpageController::class, 'ContactUs'])->name('contact');
    route::get('/quick-view', [FrontpageController::class, 'quickView'])->name('quick-view');
    route::get('/products/{slug?}', [FrontpageController::class, 'products'])->name('products');
    route::get('/search', [FrontpageController::class, 'search'])->name('search');
    route::get('/ajax-search', [FrontpageController::class, 'ajaxSearch'])->name('ajax.search');
    route::get('/product-filter', [FrontpageController::class, 'productFilter'])->name('product-filter');
    route::get('/flash-deal/{slug?}', [FrontpageController::class, 'flashDeal'])->name('flash-deal');
    route::get('/flash-deal/{deal}/{slug}', [FrontpageController::class, 'singleDealProduct'])->name('single-deal-product');
    route::get('/brand/{slug}', [FrontpageController::class, 'brandProducts'])->name('brand-products');
    route::get('/product/{slug}', [FrontpageController::class, 'singleProduct'])->name('single-product');
    route::get('/view-product', [FrontpageController::class, 'viewProduct'])->name('view-product');
    route::post('/product/get-variant-price', [FrontpageController::class, 'getVariantPrice'])->name('product.variant-price');
    route::get('/page/{slug}', [FrontpageController::class, 'page'])->name('page');
    Route::post('/client-message', [ClientMessageController::class, 'store'])->name('client-message.store');
    Route::post('/subscribe', [SubscriptionController::class, 'store'])->name('subscribe.store');
    route::get('/campaign/{slug}', [FrontpageController::class, 'campaign'])->name('campaign');
    route::get('/package-checkout/{slug}', [FrontpageController::class, 'packageCheckout'])->name('package-checkout');
    route::post('/package-order', [FrontpageController::class, 'packageOrder'])->name('package-order.store');
    route::get('/thank-you/{id}', [FrontpageController::class, 'thankYou'])->name('thank-you');
});

// ------------ utility start ----------
Route::get('/clear', function () {
    Artisan::call('cache:clear');
    Artisan::call('config:clear');
    Artisan::call('config:cache');
    Artisan::call('view:clear');
    Artisan::call('route:clear');
    Artisan::call('clear-compiled');
    session()->forget('root_menus');
    return redirect()->back()->withSuccessMessage('Cleared Successfully!');
})->name('admin.cache.clear');

Route::get('/storage-link', function () {
    Artisan::call('storage:link');
    return redirect()->back()->withSuccessMessage('Linked Successfully!');
});

Route::get('/toggle-debug', function () {
    $path = base_path('.env');
    $test = file_get_contents($path);

    $prev_status = $_ENV['APP_DEBUG'];
    if ($prev_status == 'true' && file_exists($path)) {
        file_put_contents($path, str_replace('APP_DEBUG=true', 'APP_DEBUG=false', $test));
    }
    if ($prev_status == 'false' && file_exists($path)) {
        file_put_contents($path, str_replace('APP_DEBUG=false', 'APP_DEBUG=true', $test));
    }
    Artisan::call('config:clear');
    return redirect()->back()->withSuccessMessage('changed successfully!');
});
// ------------ utility end ----------
