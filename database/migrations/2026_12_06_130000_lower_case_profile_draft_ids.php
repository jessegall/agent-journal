<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Profile draft ids are lower-case like every other id, so a read by id finds them whatever case it is given.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_draft_edits', fn (Blueprint $table) => $table->dropForeign(['draft_id']));
        DB::table('profile_drafts')->update(['id' => DB::raw('lower(id)')]);
        DB::table('profile_draft_edits')->update(['draft_id' => DB::raw('lower(draft_id)')]);
        Schema::table('profile_draft_edits', fn (Blueprint $table) => $table->foreign('draft_id')->references('id')->on('profile_drafts')->cascadeOnDelete());
    }
};
