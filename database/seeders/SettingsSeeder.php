<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key'   => 'eligible_issuer_countries',
                'value' => json_encode(['ID', 'MY', 'SG', 'TH', 'PH', 'VN', 'BN', 'KH', 'LA', 'MM', 'TL']),
                'type'  => 'json',
            ],
            [
                'key'   => 'referral_commission_rate',
                'value' => '0.01', // 1%
                'type'  => 'decimal',
            ],
            [
                'key'   => 'tenant_registration_fee',
                'value' => '100.00',
                'type'  => 'decimal',
            ],
        ];

        foreach ($settings as $setting) {
            DB::connection('central')->table('settings')->updateOrInsert(
                ['key' => $setting['key']],
                array_merge($setting, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}