<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Links a journal subagent's checkout to the inbox of its assignment, so a repeated dispatch finds it again.
     */
    public function up(): void
    {
        Schema::table('project_checkouts', function (Blueprint $table): void {
            $table->ulid('assignment_inbox_id')->nullable()->unique();
        });
    }
};
