<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_drafts', function (Blueprint $table): void {
            $table->json('working_source')->nullable();
            $table->unsignedBigInteger('working_version')->default(0);
        });

        Schema::create('profile_draft_edits', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('draft_id')->constrained('profile_drafts')->cascadeOnDelete();
            $table->unsignedBigInteger('version');
            $table->unsignedInteger('byte_start');
            $table->text('before');
            $table->text('after');
            $table->string('author_type', 16);
            $table->string('author_id');
            $table->unique(['draft_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_draft_edits');

        Schema::table('profile_drafts', fn (Blueprint $table) => $table->dropColumn([
            'working_source',
            'working_version',
        ]));
    }
};
