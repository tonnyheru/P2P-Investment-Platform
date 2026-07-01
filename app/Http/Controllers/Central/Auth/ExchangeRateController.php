<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\ExchangeRate;

class ExchangeRateController extends Controller
{
    public function index()
    {
        $rates = ExchangeRate::latest('fetched_at')->paginate(50);
        return response()->json($rates);
    }
}