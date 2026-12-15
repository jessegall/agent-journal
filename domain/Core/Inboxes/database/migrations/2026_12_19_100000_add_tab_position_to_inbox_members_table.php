<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where a member's tab of the inbox stands among its tabs; a member that never moved it stands where it joined.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inbox_members', function (Blueprint $table): void {
            $table->double('tab_position')->default(0);
        });

        DB::statement('update inbox_members set tab_position = extract(epoch from created_at)');
    }
};
