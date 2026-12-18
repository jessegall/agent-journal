<?php

declare(strict_types=1);

use Domain\Delegation\DelegationDomain;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Keeps the domain switched off where a user switched it off under its name Dispatch.
     */
    public function up(): void
    {
        DB::table('domain_switches')
            ->where('domain', 'Domain\Dispatch\DispatchDomain')
            ->update(['domain' => DelegationDomain::class]);
    }
};
