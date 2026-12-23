<?php

namespace App\Http\Middleware;

use App\Support\PublicTemplate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Applies a Superadmin's session preview to public pages and keeps it out of caches and indexes. */
class ApplyTemplatePreview
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin', 'admin/*') || ! ($preview = PublicTemplate::sessionPreview($request))) {
            return $next($request);
        }
        $request->attributes->set(PublicTemplate::PREVIEW_SESSION, $preview);
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
