<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function index()
    {
        $settings = DB::connection('central')->table('settings')->get();
        return response()->json($settings);
    }

    public function update(Request $request, string $key)
    {
        $data = $request->validate([
            'value' => ['required'],
        ]);

        DB::connection('central')->table('settings')->updateOrInsert(
            ['key' => $key],
            ['value' => is_array($data['value']) ? json_encode($data['value']) : $data['value'], 'updated_at' => now()]
        );

        return response()->json(['message' => 'Setting updated.']);
    }
}