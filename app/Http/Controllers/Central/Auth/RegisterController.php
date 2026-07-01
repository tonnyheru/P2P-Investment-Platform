<?php

namespace App\Http\Controllers\Central\Auth;

use App\Http\Controllers\Controller;
use App\Models\Central\AgentNetwork;
use App\Models\Central\Referral;
use App\Models\Central\User;
use App\Models\Central\Wallet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    /**
     * Register investor (cross-tenant, daftar di main app)
     */
    public function investor(Request $request)
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:central.users'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
            'home_currency' => ['required', 'string', 'size:3'],
            'country_code'  => ['required', 'string', 'size:2'],
            'referral_code' => ['nullable', 'string', 'exists:central.users,referral_code'],
        ]);

        return DB::connection('central')->transaction(function () use ($data) {
            $user = User::create([
                'name'          => $data['name'],
                'email'         => $data['email'],
                'password'      => $data['password'],
                'role'          => 'investor',
                'home_currency' => strtoupper($data['home_currency']),
                'country_code'  => strtoupper($data['country_code']),
                'status'        => 'active',
                'referral_code' => strtoupper(Str::random(8)),
            ]);

            // Buat wallet otomatis saat register
            Wallet::create([
                'user_id'       => $user->id,
                'currency_code' => strtoupper($data['home_currency']),
                'balance'       => '0.00000000',
            ]);

            // Catat referral jika ada
            if (! empty($data['referral_code'])) {
                $referrer = User::where('referral_code', $data['referral_code'])->first();
                if ($referrer) {
                    Referral::create([
                        'referrer_id'      => $referrer->id,
                        'referred_user_id' => $user->id,
                        'referral_code'    => $data['referral_code'],
                        'used_at'          => now(),
                    ]);
                }
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Investor registered successfully.',
                'token'   => $token,
                'user'    => $user,
            ], 201);
        });
    }

    /**
     * Register agent (cross-tenant)
     */
    public function agent(Request $request)
    {
        $data = $request->validate([
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'email', 'unique:central.users'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],
            'country_code'    => ['required', 'string', 'size:2'],
            'referral_code'   => ['nullable', 'string', 'exists:central.agent_networks,agent_id'],
        ]);

        return DB::connection('central')->transaction(function () use ($data) {
            $user = User::create([
                'name'         => $data['name'],
                'email'        => $data['email'],
                'password'     => $data['password'],
                'role'         => 'agent',
                'country_code' => strtoupper($data['country_code']),
                'status'       => 'active',
            ]);

            // Cari parent agent jika ada referral
            $parentAgentId = null;
            if (! empty($data['referral_code'])) {
                $parentUser = User::where('referral_code', $data['referral_code'])
                    ->where('role', 'agent')
                    ->first();
                if ($parentUser) {
                    $parentAgentId = $parentUser->id;
                }
            }

            AgentNetwork::create([
                'agent_id'        => $user->id,
                'parent_agent_id' => $parentAgentId,
                'tier'            => 'bronze',
                'downline_count'  => 0,
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Agent registered successfully.',
                'token'   => $token,
                'user'    => $user,
            ], 201);
        });
    }

    /**
     * Register tenant (operator platform baru)
     */
    public function tenant(Request $request)
    {
        $data = $request->validate([
            'tenant_name'   => ['required', 'string', 'max:255'],
            'subdomain'     => ['required', 'string', 'alpha_dash', 'unique:central.tenants'],
            'currency_code' => ['required', 'string', 'size:3'],
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'unique:central.users'],
            'password'      => ['required', 'string', 'min:8', 'confirmed'],
            'country_code'  => ['required', 'string', 'size:2'],
        ]);

        return DB::connection('central')->transaction(function () use ($data) {
            // Buat admin user untuk tenant ini
            $adminUser = User::create([
                'name'         => $data['name'],
                'email'        => $data['email'],
                'password'     => $data['password'],
                'role'         => 'admin',
                'country_code' => strtoupper($data['country_code']),
                'status'       => 'pending',
            ]);

            // Buat tenant
            $tenant = \App\Models\Central\Tenant::create([
                'id'            => Str::uuid(),
                'name'          => $data['tenant_name'],
                'subdomain'     => $data['subdomain'],
                'currency_code' => strtoupper($data['currency_code']),
                'status'        => 'pending',
            ]);

            // Hubungkan admin ke tenant
            DB::connection('central')->table('tenant_user')->insert([
                'id'        => Str::uuid(),
                'tenant_id' => $tenant->id,
                'user_id'   => $adminUser->id,
                'role'      => 'admin',
                'joined_at' => now(),
            ]);

            return response()->json([
                'message' => 'Tenant registration submitted. Awaiting admin approval and $100 registration fee.',
                'tenant'  => $tenant,
            ], 201);
        });
    }
}