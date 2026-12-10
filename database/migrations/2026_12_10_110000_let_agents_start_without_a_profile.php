<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An agent starts without a profile unless a user gives it one, and the journal ships no profile: the profile of an
 * agent, a session and a dispatch request may be absent, and the keys of the profiles the journal used to ship are
 * cleared.
 */
return new class extends Migration
{
    private const array SHIPPED_KEYS = ['agent', 'read-only-subagent', 'writing-subagent', 'script-editor', 'reporter'];

    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->string('profile_key', 64)->nullable()->change();
        });

        Schema::table('agent_sessions', function (Blueprint $table): void {
            $table->string('profile_key', 128)->nullable()->change();
            $table->unsignedInteger('profile_revision')->nullable()->change();
        });

        Schema::table('agent_dispatch_requests', function (Blueprint $table): void {
            $table->string('profile_key', 64)->nullable()->change();
        });

        DB::table('agents')->whereIn('profile_key', self::SHIPPED_KEYS)->update(['profile_key' => null]);
        DB::table('agent_sessions')->whereIn('profile_key', self::SHIPPED_KEYS)
            ->update(['profile_key' => null, 'profile_revision' => null]);
        DB::table('agent_dispatch_requests')->whereIn('profile_key', self::SHIPPED_KEYS)->update(['profile_key' => null]);
        DB::table('session_policies')->whereIn('profile_key', self::SHIPPED_KEYS)
            ->update(['profile_key' => null, 'profile_revision' => null]);
    }
};
