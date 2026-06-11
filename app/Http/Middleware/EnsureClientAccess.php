<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureClientAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $client = Client::current();

        if ($client === null) {
            return $next($request);
        }

        if (Auth::check() && Auth::user()->client_id !== $client->id) {
            Auth::logoutCurrentDevice();

            abort(403, 'Unauthorized client access');
        }

        return $next($request);
    }
}
