<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A reader only observes a message or takes part in its work: no grant is exclusive, and a profile that claimed
 * messages takes part instead.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP INDEX IF EXISTS message_handlings_one_claim');

        Schema::table('message_handlings', function (Blueprint $table) {
            $table->dropColumn('exclusive');
        });

        DB::table('profile_revisions')->where('message_work', 'claim')->update(['message_work' => 'participate']);
    }
};
