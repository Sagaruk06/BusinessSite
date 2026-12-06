<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StripChatGptUtmSource
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $queryString = (string) $request->server('QUERY_STRING', '');
        if ($queryString === '') {
            return $next($request);
        }

        $remaining = [];
        $removed = false;

        foreach (explode('&', $queryString) as $parameter) {
            if ($parameter === '') {
                continue;
            }

            [$key, $value] = array_pad(explode('=', $parameter, 2), 2, '');
            if (strcasecmp(urldecode($key), 'utm_source') === 0 && strcasecmp(urldecode($value), 'chatgpt.com') === 0) {
                $removed = true;

                continue;
            }

            $remaining[] = $parameter;
        }

        if (! $removed) {
            return $next($request);
        }

        $path = explode('?', $request->getRequestUri(), 2)[0] ?: '/';
        $target = $path.($remaining === [] ? '' : '?'.implode('&', $remaining));

        return redirect()->to($target);
    }
}
