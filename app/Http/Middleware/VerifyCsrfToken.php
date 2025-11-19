<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        // Exclude API routes from CSRF protection
        '/api/*',
        
        // Exclude password reset routes if they're still causing issues
        '/reset-password',
        '/forgot-password',
        
        // Add any other web routes that might need exclusion
        // (but be careful with security implications)
    ];
}