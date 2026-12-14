<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives every script compiled before scripts had stores an empty list of stores, the shape a compiled script is read in.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("update script_revisions set compiled = jsonb_set(compiled, '{stores}', '[]'::jsonb) where compiled is not null and jsonb_typeof(compiled) = 'object' and not jsonb_exists(compiled, 'stores')");
    }
};
