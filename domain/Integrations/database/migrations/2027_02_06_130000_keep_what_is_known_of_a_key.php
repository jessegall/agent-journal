<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps when the key of an account ends, for which end its user got a notification, and how far the key reaches at its
 * service. Nothing is known of the keys that are there. A user may have several accounts of GitLab, one at each server.
 */
return new class extends Migration
{
    private const string UNIQUE = 'integration_accounts_actor_id_provider_unique';

    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->date('key_ends_on')->nullable()->index();
            $table->date('key_end_noted_for')->nullable();
            $table->string('key_scope')->nullable();
        });

        $this->allowSeveralOf("'github', 'git', 'gitlab'");
    }

    public function down(): void
    {
        DB::table('integration_accounts')->where('provider', 'gitlab')->update(['provider' => 'git']);

        $this->allowSeveralOf("'github', 'git'");

        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropColumn(['key_ends_on', 'key_end_noted_for', 'key_scope']);
        });
    }

    /**
     * Lets a user have one account of each service, and any number of those named.
     */
    private function allowSeveralOf(string $providers): void
    {
        $name = self::UNIQUE;

        DB::statement("drop index {$name}");
        DB::statement(<<<SQL
            create unique index {$name} on integration_accounts (actor_id, provider)
            where provider not in ({$providers})
            SQL);
    }
};
