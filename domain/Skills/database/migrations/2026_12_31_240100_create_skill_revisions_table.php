<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Keeps every version of the text of a skill; the text there is now is the first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('skill_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->unsignedInteger('number');

            $table->string('actor_id', 64);
            $table->string('name', 120);

            $table->text('body');
            $table->string('description', 400);
            $table->timestampTz('created_at');

            $table->unique(['skill_id', 'number']);
        });

        $texts = DB::table('skills')->get();

        $versions = $texts->map(static fn (object $revision): array => [
            'id' => (string) Str::ulid(),
            'skill_id' => $revision->id,
            'number' => 1,
            'actor_id' => $revision->text_actor_id ?? $revision->actor_id,
            'name' => $revision->name,
            'body' => $revision->body,
            'description' => $revision->description,
            'created_at' => $revision->updated_at,
        ]);

        DB::table('skill_revisions')->insert($versions->all());
    }
};
