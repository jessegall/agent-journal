<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The journal ships no profile: the profiles it used to ship are removed with their revisions, skills, drafts and
 * retirements; every profile left is one a user made.
 */
return new class extends Migration
{
    private const array SHIPPED_KEYS = ['agent', 'read-only-subagent', 'writing-subagent', 'script-editor', 'reporter'];

    public function up(): void
    {
        DB::table('profile_drafts')->whereIn('profile_key', self::SHIPPED_KEYS)->delete();
        DB::table('profile_revision_retirements')->whereIn('profile_key', self::SHIPPED_KEYS)->delete();
        DB::table('profiles')->whereIn('key', self::SHIPPED_KEYS)->delete();
    }
};
