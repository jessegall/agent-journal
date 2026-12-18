<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Names a build by the toolkits it holds and its target, never by a profile: the builds made so far go, as each is made
 * again on its next use.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('toolkit_builds')->delete();

        DB::statement('drop index toolkit_builds_history');

        Schema::table('toolkit_builds', static function (Blueprint $table): void {
            $table->dropUnique(['profile_id', 'choice_version', 'target_digest']);
            $table->dropColumn(['profile_id', 'choice_version', 'profile_name']);

            $table->jsonb('manifest');
            $table->unique(['selection_digest', 'target_digest']);
        });

        DB::statement('create index toolkit_builds_history on toolkit_builds (selection_digest, created_at desc, id desc)');
    }

    public function down(): void
    {
        DB::table('toolkit_builds')->delete();

        DB::statement('drop index toolkit_builds_history');

        Schema::table('toolkit_builds', static function (Blueprint $table): void {
            $table->dropUnique(['selection_digest', 'target_digest']);
            $table->dropColumn('manifest');

            $table->string('profile_id', 64);
            $table->unsignedInteger('choice_version');
            $table->string('profile_name', 120);
            $table->unique(['profile_id', 'choice_version', 'target_digest']);
        });

        DB::statement('create index toolkit_builds_history on toolkit_builds (profile_id, created_at desc, id desc)');
    }
};
