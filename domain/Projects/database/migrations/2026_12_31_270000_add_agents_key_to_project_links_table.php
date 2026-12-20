<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the key agents on the server work in the linked folder with, kept by its hash and the time it was given.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->char('agents_key_digest', 64)->nullable()->unique();
            $table->timestamp('agents_key_issued_at')->nullable();
        });
    }
};
