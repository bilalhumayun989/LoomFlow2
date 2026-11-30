<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveInterfaceMode
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && $request->routeIs(
            'dashboard',
            'home',
            'factory.orders',
            'factory.checking',
            'factory.reports',
            'factory.parchis',
            'bags.*',
            'sizing.*',
            'parts.*',
            'fabric.*',
            'sales.*',
            'production.*',
            'invoices.*',
            'accounts.*',
            'expenses.*',
            'ledgers.*',
        )) {
            $request->query->set('mode', $user->interfaceMode());
        }

        return $next($request);
    }
}
