<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class CspMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        if (!config('csp.enabled')) {
            return $next($request);
        }

        // Skip CSP for excluded paths
        foreach (config('csp.except', []) as $except) {
            if ($request->is($except)) {
                return $next($request);
            }
        }

        $response = $next($request);

        // Generate nonce for this request
        $nonce = base64_encode(random_bytes(16));

        // Share nonce with views for inline scripts/styles
        $request->attributes->set('csp_nonce', $nonce);

        // Build CSP header value
        $policy = $this->buildPolicy($nonce);
        $headerName = config('csp.report_only') ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';

        $response->headers->set($headerName, $policy);

        // Also expose nonce via custom header for JavaScript access
        if (config('csp.nonce.enabled')) {
            $response->headers->set(config('csp.nonce.header_name'), $nonce);
        }

        return $response;
    }

    /**
     * Build the CSP policy string from configuration.
     */
    protected function buildPolicy(string $nonce): string
    {
        $directives = config('csp.directives', []);
        $parts = [];

        foreach ($directives as $directive => $values) {
            if (is_bool($values) && $values) {
                // Boolean directives (e.g., upgrade-insecure-requests)
                $parts[] = $directive;
                continue;
            }

            if (!is_array($values)) {
                $values = [$values];
            }

            $processedValues = [];
            foreach ($values as $value) {
                if (str_contains($value, "'self'")) {
                    $processedValues[] = "'self'";
                } elseif (str_contains($value, "'unsafe-inline'")) {
                    // Replace unsafe-inline with nonce for script-src and style-src
                    if (in_array($directive, ['script-src', 'style-src'])) {
                        $processedValues[] = "'nonce-{$nonce}'";
                    } else {
                        $processedValues[] = "'unsafe-inline'";
                    }
                } elseif (str_contains($value, "'unsafe-eval'")) {
                    $processedValues[] = "'unsafe-eval'";
                } else {
                    $processedValues[] = $value;
                }
            }

            if (!empty($processedValues)) {
                $parts[] = $directive . ' ' . implode(' ', $processedValues);
            }
        }

        // Add report-uri if configured
        if ($reportUri = config('csp.report_uri')) {
            $parts[] = "report-uri {$reportUri}";
        }

        return implode('; ', $parts);
    }
}