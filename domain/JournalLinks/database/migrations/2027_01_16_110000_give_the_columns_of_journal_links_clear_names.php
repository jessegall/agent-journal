<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives the columns the names their values go by: a type, the last contact, and what is allowed or cancelled.
     */
    public function up(): void
    {
        Schema::table('journal_links', static function (Blueprint $table): void {
            $table->renameColumn('known_kinds', 'known_types');
            $table->renameColumn('may_work', 'is_work_allowed');
            $table->renameColumn('heard_at', 'last_contact_at');
        });

        Schema::table('journal_invites', static function (Blueprint $table): void {
            $table->renameColumn('withdrawn_at', 'cancelled_at');
        });

        Schema::table('remote_members', static function (Blueprint $table): void {
            $table->renameColumn('kind', 'type');
        });

        Schema::table('link_changes', static function (Blueprint $table): void {
            $table->renameColumn('kind', 'type');
        });

        Schema::table('linked_messages', static function (Blueprint $table): void {
            $table->renameColumn('is_ours', 'is_local');
        });
    }
};
