<?php

namespace App\Http\Middleware;

use App\Models\Client;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class ResolveClientFromSubdomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $parts = explode('.', $host);

        if (count($parts) >= 3) {
            $subdomain = $parts[0];
            $client = Client::where('slug', $subdomain)->first();

            if ($client === null) {
                abort(404, 'Client not found');
            }

            app()->instance('current.client', $client);
            URL::defaults(['client' => $subdomain]);
        }

        return $next($request);
    }
}
