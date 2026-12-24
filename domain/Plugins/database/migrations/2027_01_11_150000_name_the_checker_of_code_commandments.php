<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Names the checker, its files and its settings in each release of Code Commandments staged before a plugin named
     * its checker itself, as every check ran that one.
     */
    public function up(): void
    {
        $checker = json_encode([
            'key' => 'code-commandments',
            'files' => ['**/*.php'],
            'settings' => '.commandments/config.json',
        ]);

        DB::update(<<<'SQL'
            update plugin_releases
            set manifest = (plugin_releases.manifest::jsonb || jsonb_build_object('checker', ?::jsonb))::json
            from plugins
            where plugins.id = plugin_releases.plugin_id
                and plugins.key = 'code-commandments'
                and plugin_releases.manifest::jsonb -> 'checker' is null
            SQL, [$checker]);
    }
};
