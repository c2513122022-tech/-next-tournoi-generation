<?php
namespace App\Http\Middleware;
use Closure;
class OwnTournament {public function handle($request, Closure $next){$t=$request->route('tournament');abort_unless($request->user() && (!$t || (int)$t->user_id===(int)$request->user()->id),403);return $next($request);}}
