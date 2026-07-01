<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Middleware\InitializeTenancyBySubdomain as BaseMiddleware;

/**
 * Extend middleware bawaan stancl/tenancy.
 * Otomatis mendeteksi subdomain dari request dan switch ke tenant database.
 */
class InitializeTenancyBySubdomain extends BaseMiddleware
{
    //
}