<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Keeps every version of the text of an instruction; the text there is now is the first.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_instruction_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_instruction_id')->constrained('user_instructions')->cascadeOnDelete();
            $table->unsignedInteger('number');

            $table->string('actor_id', 64);
            $table->string('name', 120);

            $table->text('body');
            $table->timestampTz('created_at');

            $table->unique(['user_instruction_id', 'number']);
        });

        $journal = (string) DB::table('actors')->orderBy('created_at')->value('id');
        $texts = DB::table('user_instructions')->get();

        $versions = $texts->map(static fn (object $revision): array => [
            'id' => (string) Str::ulid(),
            'user_instruction_id' => $revision->id,
            'number' => 1,
            'actor_id' => $revision->text_actor_id ?? $journal,
            'name' => $revision->name,
            'body' => $revision->body,
            'created_at' => $revision->updated_at,
        ]);

        DB::table('user_instruction_revisions')->insert($versions->all());
    }
};
