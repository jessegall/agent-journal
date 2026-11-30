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
        // The name of the folder each project is mounted at under /projects, kept for good: its label in plain letters.
        Schema::table('projects', function (Blueprint $table): void {
            $table->string('folder_name')->nullable();
        });

        $taken = ['scratch'];

        foreach (DB::table('projects')->orderBy('id')->get(['id', 'label']) as $project) {
            $slug = Str::slug($project->label);
            $name = $slug === '' ? 'project' : $slug;
            $name = in_array($name, $taken, true) ? $name.'-'.strtolower(substr($project->id, -6)) : $name;
            $taken[] = $name;
            DB::table('projects')->where('id', $project->id)->update(['folder_name' => $name]);
        }

        Schema::table('projects', function (Blueprint $table): void {
            $table->string('folder_name')->nullable(false)->unique()->change();
        });

        // A start frozen before this mounted each project under its id, so its grants keep that folder.
        foreach (DB::table('session_policies')->get(['id', 'execution_policy']) as $policy) {
            $execution = json_decode($policy->execution_policy, true);
            $grants = $execution['grants'] ?? [];

            foreach ($grants as $index => $grant) {
                $grants[$index]['folderName'] = $grant['workspace']['project_id'];
            }

            $execution['grants'] = $grants;
            DB::table('session_policies')->where('id', $policy->id)
                ->update(['execution_policy' => json_encode($execution)]);
        }
    }
};
