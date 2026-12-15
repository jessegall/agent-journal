<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * When a member last opened the inbox; a member that never opened it counts from when it joined.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->timestampTz('opened_at')->useCurrent();
        });

        DB::statement('update inbox_members set opened_at = created_at');
    }
};
