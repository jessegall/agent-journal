<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the permissions a project's choice of a plugin holds, whether the project's owner may apply an update
     * within them, and the release, settings and permissions it used before its last update, to restore; the settings
     * and permissions are empty while there is none. A choice made before holds the permissions of its release.
     */
    public function up(): void
    {
        Schema::table('project_plugins', function (Blueprint $table): void {
            $table->json('permissions')->nullable();
            $table->boolean('managers_may_update')->default(false);
            $table->foreignUlid('previous_release_id')->nullable()->constrained('plugin_releases');
            $table->json('previous_settings')->nullable();
            $table->json('previous_permissions')->nullable();
        });

        $choices = DB::table('project_plugins')
            ->join('plugin_releases', 'plugin_releases.id', '=', 'project_plugins.release_id')
            ->select(['project_plugins.id', 'plugin_releases.capabilities'])
            ->lazyById(100, 'project_plugins.id', 'id');

        foreach ($choices as $choice) {
            DB::table('project_plugins')->where('id', $choice->id)->update([
                'permissions' => $choice->capabilities,
                'previous_settings' => '{}',
                'previous_permissions' => '[]',
            ]);
        }

        Schema::table('project_plugins', function (Blueprint $table): void {
            $table->json('permissions')->nullable(false)->change();
            $table->json('previous_settings')->nullable(false)->change();
            $table->json('previous_permissions')->nullable(false)->change();
        });
    }
};
