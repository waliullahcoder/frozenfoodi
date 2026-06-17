<?php

namespace App\Providers;

use App\Models\AdminMenu;
use App\Models\Setting;
use App\Models\AdminSetting;
use App\Models\Menu;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        view()->composer('*', function ($view) {
            $root_menus = Cache::remember('root_menus', 3600, function () {
                return AdminMenu::root()
                    ->with(['children', 'actions'])
                    ->where('status', 1)
                    ->orderBy('order', 'asc')
                    ->get();
            });
            $admin_setting = Cache::remember('admin_setting', 3600, function () {
                return AdminSetting::first();
            });
            $setting = Cache::remember('setting', 3600, function () {
                return Setting::first();
            });
            $menus = Cache::remember('menus', 3600, function () {
                return Menu::with(['rootItems', 'items'])->where('status', 1)->get();
            });
            $cart = session()->get('cart') ?? array();
            $view->with(['root_menus' => $root_menus, 'setting' => $setting, 'admin_setting' => $admin_setting, 'cart' => $cart, 'menus' => $menus]);
        });
    }
}
