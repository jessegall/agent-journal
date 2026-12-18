<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_revisions', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('document_id')->constrained('documents')->cascadeOnDelete();
            $table->unsignedInteger('number');

            $table->string('actor_id', 64);
            $table->string('title', 200);
            $table->string('abstract', 400)->nullable();

            $table->text('body')->nullable();
            $table->timestampTz('created_at');
            $table->unique(['document_id', 'number']);
        });

        $documents = DB::table('documents')->get();

        $firstRevisions = $documents->map(static fn (object $document): array => [
            'id' => (string) Str::ulid(),
            'document_id' => $document->id,
            'number' => 1,
            'actor_id' => $document->actor_id,
            'title' => $document->title,
            'abstract' => $document->abstract,
            'body' => $document->body,
            'created_at' => $document->updated_at,
        ]);

        DB::table('document_revisions')->insert($firstRevisions->all());
    }
};
