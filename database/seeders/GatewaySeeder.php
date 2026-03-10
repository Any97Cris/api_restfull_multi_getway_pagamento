<?php

namespace Database\Seeders;

use App\Models\Gateway;
use Illuminate\Database\Seeder;

class GatewaySeeder extends Seeder
{
    public function run(): void
    {
        $gateways = [
            [
                'name' => 'gateway1',
                'is_active' => true,
                'priority' => 1,
            ],
            [
                'name' => 'gateway2',
                'is_active' => true,
                'priority' => 2,
            ],
        ];

        foreach ($gateways as $gateway) {
            Gateway::firstOrCreate(
                ['name' => $gateway['name']],
                $gateway
            );
        }
    }
}
