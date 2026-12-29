<?php

declare(strict_types=1);

use App\Engine\Extensions\ExtensionList;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Adds the version of an extension that was installed last with success: the one the journal holds, and for one it
     * no longer holds the one handed over last.
     */
    public function up(): void
    {
        Schema::table('extensions', function (Blueprint $table): void {
            $table->ulid('installed_version_id')->nullable();
        });

        foreach (app(ExtensionList::class)->installed() as $entry) {
            DB::table('extensions')
                ->where('package', $entry->package)
                ->update(['installed_version_id' => Str::lower($entry->version)]);
        }

        DB::statement(<<<'SQL'
            UPDATE extensions SET installed_version_id = (
                SELECT id FROM extension_versions
                WHERE extension_versions.extension_id = extensions.id AND used_at IS NOT NULL
                ORDER BY used_at DESC LIMIT 1
            )
            WHERE installed_version_id IS NULL
            SQL);
    }
};
