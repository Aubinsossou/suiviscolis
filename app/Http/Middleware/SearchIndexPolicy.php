<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
class SearchIndexPolicy
{
 public function handle(Request $request, Closure $next) {
  $response=$next($request);
  $private=$request->is('admin', 'admin/*', 'compte', 'compte/*', 'konto', 'konto/*', 'signalement/*', 'meldung/*', 'expedier', 'expedier/*', 'versand', 'versand/*', 'suivi/*','sendung/*', 'livreur', 'livreur/*', 'equipe', 'equipe/*', 'dhl', 'informations/*', 'informationen/*') || ($request->is('/') && ($request->query->has('tracking') || $request->query->has('sendungsnummer')));
  if ($private) $response->headers->set('X-Robots-Tag','noindex, nofollow');
  if ($request->is('admin','admin/*','compte','compte/*','konto','konto/*','kontakt','geschaeftskunde-werden','geschaeftskunden-kontakt','meldung/*','expedier','expedier/*','versand','versand/*','livreur','livreur/*','equipe','equipe/*','suivi/*','sendung/*') || ($request->is('/') && ($request->query->has('tracking') || $request->query->has('sendungsnummer')))) $response->headers->set('Cache-Control','private, no-store');
  return $response;
 }
}
