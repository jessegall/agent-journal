<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every connection the actor who manages it: the one who asked for it.
     */
    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('owner_actor_id', 64)->nullable();
        });

        DB::table('integration_accounts')->update(['owner_actor_id' => DB::raw('actor_id')]);

        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('owner_actor_id', 64)->nullable(false)->change();
        });
    }
};
