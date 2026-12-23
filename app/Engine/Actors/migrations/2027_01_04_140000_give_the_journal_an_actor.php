<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Gives the journal an actor of its own, under the one id it has in every installation.
     */
    public function up(): void
    {
        DB::table('actors')->insertOrIgnore([
            'id' => '0000000000000000000000jrn1',
            'name' => 'Journal',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
