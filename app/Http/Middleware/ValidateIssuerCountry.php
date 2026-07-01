<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ValidateIssuerCountry
{
    public function handle(Request $request, Closure $next): Response
    {
        $countryCode = $request->input('country_code');

        if (! $countryCode) {
            return response()->json(['message' => 'Country code is required.'], 422);
        }

        // Ambil daftar negara yang diizinkan dari settings (central DB)
        $setting = DB::connection('central')
            ->table('settings')
            ->where('key', 'eligible_issuer_countries')
            ->first();

        $eligibleCountries = $setting
            ? json_decode($setting->value, true)
            : ['ID', 'MY', 'SG', 'TH', 'PH', 'VN', 'BN', 'KH', 'LA', 'MM', 'TL'];

        if (! in_array(strtoupper($countryCode), $eligibleCountries)) {
            return response()->json([
                'message' => 'Your country is not eligible to register as an Issuer.',
            ], 403);
        }

        return $next($request);
    }
}