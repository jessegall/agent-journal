<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every account the actor who manages it: its owner, whoever signed in to it, or the first user.
     */
    public function up(): void
    {
        Schema::table('accounts', static function (Blueprint $table): void {
            $table->string('owner_actor_id', 64)->nullable();
        });

        DB::table('accounts')->whereNotNull('actor_id')->update(['owner_actor_id' => DB::raw('actor_id')]);

        $signedInBy = DB::table('account_logins')->select('actor_id')->whereColumn('account_logins.id', 'accounts.id');

        DB::table('accounts')->whereNull('owner_actor_id')->update(['owner_actor_id' => $signedInBy]);

        $firstUserId = DB::table('users')->orderBy('created_at')->orderBy('id')->value('id');

        DB::table('accounts')->whereNull('owner_actor_id')->update(['owner_actor_id' => $firstUserId]);

        Schema::table('accounts', static function (Blueprint $table): void {
            $table->string('owner_actor_id', 64)->nullable(false)->change();
        });
    }
};
