<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets an account be for everyone, as every account was so far, or for the users its owner chooses.
     */
    public function up(): void
    {
        Schema::table('accounts', static function (Blueprint $table): void {
            $table->boolean('is_for_everyone')->default(true);
            $table->jsonb('user_ids')->default('[]');
        });

        // The login on a user's own machine is theirs alone.
        DB::table('accounts')->whereNotNull('actor_id')->update(['is_for_everyone' => false]);
    }
};
