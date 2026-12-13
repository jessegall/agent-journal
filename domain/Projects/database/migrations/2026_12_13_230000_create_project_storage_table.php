<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Creates the project_storage table, moves the folder of every project to it, and creates the table of unknown volumes.
     */
    public function up(): void
    {
        Schema::create('project_storage', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('project_id')->constrained('projects')->cascadeOnDelete();

            $table->string('type', 16);
            $table->text('location');
            $table->ulid('generation')->unique();
            $table->string('status', 16);

            $table->unsignedBigInteger('free_bytes')->nullable();
            $table->unsignedBigInteger('total_bytes')->nullable();

            $table->timestampTz('checked_at')->nullable();
            $table->timestampsTz();
        });

        foreach (DB::table('projects')->where('folder', '!=', '')->get() as $project) {
            $id = Str::lower((string) Str::ulid());
            $generation = Str::lower((string) Str::ulid());

            DB::table('project_storage')->insert([
                'id' => $id,
                'project_id' => $project->id,
                'type' => 'folder',
                'location' => $project->folder,
                'generation' => $generation,
                'status' => 'not-checked',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn('folder');
        });

        Schema::create('unknown_volumes', function (Blueprint $table): void {
            $table->ulid('id')->primary();

            $table->string('name', 255)->unique();
            $table->string('fault', 16);
            $table->string('made_at', 40);

            $table->timestampsTz();
        });
    }
};
