<?php

declare(strict_types=1);

use Domain\Machines\MachinesDomain;
use Domain\Terminals\TerminalsDomain;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Keeps machines off where a user switched terminals off, as the machines were part of that domain.
     */
    public function up(): void
    {
        $isOff = DB::table('domain_switches')->where('domain', TerminalsDomain::class)->where('is_on', false)->exists();

        if (! $isOff) {
            return;
        }

        $now = now();

        DB::table('domain_switches')->updateOrInsert(
            ['domain' => MachinesDomain::class],
            ['id' => (string) Str::ulid(), 'is_on' => false, 'created_at' => $now, 'updated_at' => $now],
        );
    }
};
