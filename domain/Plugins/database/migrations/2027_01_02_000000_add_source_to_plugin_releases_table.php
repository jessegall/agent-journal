<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds where each release was staged from: a shipped package, an imported folder or a Git repository, with the tag
     * or branch of a repository. A release staged before is one of a shipped package, named by its plugin's key.
     */
    public function up(): void
    {
        Schema::table('plugin_releases', function (Blueprint $table): void {
            $table->string('source_type', 16)->default('shipped');
            $table->string('source_location', 400)->default('');
            $table->string('source_revision', 120)->nullable();
        });

        foreach (DB::table('plugins')->select(['id', 'key'])->lazyById(100) as $plugin) {
            DB::table('plugin_releases')->where('plugin_id', $plugin->id)->update(['source_location' => $plugin->key]);
        }
    }
};
