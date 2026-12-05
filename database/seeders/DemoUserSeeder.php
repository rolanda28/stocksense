<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\PortfolioService;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(PortfolioService $portfolios): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@stocksense.test'],
            ['name' => 'Akun Demo', 'password' => 'password']
        );

        $portfolios->createFor($user);
    }
}
