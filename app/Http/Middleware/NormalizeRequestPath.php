<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeRequestPath
{
    /**
     * Redirect URLs like //admin/login to /admin/login (domain/ + /path typos).
     *
     * Important: parse_url('//admin/login') treats it as a host — never use parse_url on these paths.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $raw = (string) $request->server->get('REQUEST_URI', $request->getRequestUri());
        $parts = explode('?', $raw, 2);
        $pathPart = $parts[0];

        if (! str_contains($pathPart, '//')) {
            return $next($request);
        }

        $normalized = '/'.trim((string) preg_replace('#/+#', '/', $pathPart), '/');
        if ($normalized === $pathPart) {
            return $next($request);
        }

        $query = $parts[1] ?? null;

        return redirect()->to($normalized.($query ? '?'.$query : ''), 301);
    }
}
