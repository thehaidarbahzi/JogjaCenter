<?php

namespace Database\Seeders;

use App\Models\Superset;
use Illuminate\Database\Seeder;

class SupersetSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $connections = [
            [
                'host' => 'bi.jogjakota.go.id',
                'username' => 'svc_jogjacenter_prod',
                'password' => 'secret_prod_password',
            ],
            [
                'host' => 'superset.bappeda.go.id',
                'username' => 'bappeda_analitik',
                'password' => 'secret_bappeda_password',
            ],
            [
                'host' => 'staging-bi.jogjakota.go.id',
                'username' => 'svc_staging',
                'password' => 'secret_staging_password',
            ],
        ];

        foreach ($connections as $conn) {
            Superset::firstOrCreate(
                ['host' => $conn['host']],
                [
                    'username' => $conn['username'],
                    'password' => $conn['password'],
                ]
            );
        }
    }
}
