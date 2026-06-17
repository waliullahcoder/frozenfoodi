<?php

namespace App\Http\Middleware;

use App\Models\AdminMenu;
use App\Models\AdminMenuAction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;

class AdminPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->role == 1 || Auth::check() && Auth::user()->role == 3) {
            $currentRouteName = $request->route()->getName();
            $menu = AdminMenu::where('route', $currentRouteName)->first();
            if (!is_null($menu)) {
                $currentRoutePermission = Permission::findById($menu->permission_id);
            } else {
                $menuAction = AdminMenuAction::where('route', $currentRouteName)->first();
                if ($menuAction) {
                    $currentRoutePermission = Permission::findById($menuAction->permission_id);
                } else {
                    $currentRoutePermission = NULL;
                }
            }

            if (!is_null($currentRoutePermission)) {
                if (Auth::user()->can($currentRoutePermission->name)) {
                    return $next($request);
                } else {
                    if ($request->ajax()) {
                        return response()->json(['status' => 'error']);
                    }
                    return redirect()->back()->withErrors('You do not have Access to do this action!');
                }
            }

            return $next($request);
        } else {
            Session::put('url.intended', url()->current());
            return redirect()->route('admin.login.index');
        }
    }
}
