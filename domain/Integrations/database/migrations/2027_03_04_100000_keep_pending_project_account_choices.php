<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps project account choices until their checks end or resume.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_github_accounts', static function (Blueprint $table): void {
            $table->ulid('choice_id')->nullable();
            $table->ulid('choice_account_id')->nullable();
            $table->ulid('choice_actor_id')->nullable();
            $table->timestamp('choice_started_at')->nullable();
            $table->index(['choice_started_at', 'id']);
        });
    }
};
