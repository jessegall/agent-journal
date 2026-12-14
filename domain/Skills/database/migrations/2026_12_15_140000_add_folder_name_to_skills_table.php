<?php

declare(strict_types=1);

use Domain\Skills\Support\SkillFolderName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The folder name a program finds each skill under, in lower case and unique.
 */
return new class extends Migration
{
    /**
     * Adds the folder name, gives every skill there is one, the oldest first and a number after a name that is taken, and
     * makes it unique.
     */
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->text('folder_name')->nullable();
        });

        $skills = DB::table('skills')->orderBy('number')->get();

        DB::table('skills')->upsert($this->withFolderNames($skills->values()->all()), ['id'], ['folder_name']);

        Schema::table('skills', function (Blueprint $table): void {
            $table->unique('folder_name');
        });
    }

    /**
     * Each skill's columns with its folder name, the oldest first, with a number after a folder name already taken.
     *
     * @param  list<stdClass>  $skills
     * @return list<array<string, mixed>>
     */
    private function withFolderNames(array $skills): array
    {
        $taken = [];
        $named = [];

        foreach ($skills as $skill) {
            $base = SkillFolderName::of($skill->name);
            $name = $base;
            $suffix = 2;

            while (in_array($name, $taken, true)) {
                $name = "{$base}-{$suffix}";
                $suffix++;
            }

            $taken[] = $name;

            $named[] = [
                ...(array) $skill,
                'folder_name' => $name,
            ];
        }

        return $named;
    }

    /**
     * Takes the folder name away again.
     */
    public function down(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->dropColumn('folder_name');
        });
    }
};
