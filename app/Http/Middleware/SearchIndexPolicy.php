<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class SearchIndexPolicy
{
 public function handle(Request $request, Closure $next) {
  $response=$next($request);
  $private=$request->is('admin', 'admin/*', 'compte', 'compte/*', 'signalement/*', 'expedier', 'expedier/*', 'suivi/*', 'livreur', 'livreur/*', 'equipe', 'equipe/*', 'dhl', 'informations/*') || ($request->is('/') && $request->query->has('tracking'));
  if ($private) $response->headers->set('X-Robots-Tag','noindex, nofollow');
  if ($request->is('admin','admin/*','compte','compte/*','expedier','expedier/*','livreur','livreur/*','equipe','equipe/*','suivi/*') || ($request->is('/') && $request->query->has('tracking'))) $response->headers->set('Cache-Control','private, no-store');
  return $response;
 }
}
