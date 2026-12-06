<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class EnsureCustomer {
 public function handle(Request $request, Closure $next) {
  if(!$request->user()) { if($request->isMethod('GET')) $request->session()->put('customer.shipping_intended', true); return redirect()->route('account.login'); }
  abort_unless($request->user()->role==='customer' && !$request->user()->is_admin && $request->user()->is_active,403);
  return $next($request);
 }
}
