<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the server of an account of a Git server, of which a user may have several. Every account there is stays as it
 * is.
 */
return new class extends Migration
{
    private const string UNIQUE = 'integration_accounts_actor_id_provider_unique';

    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('server')->nullable();
        });

        $this->allowSeveralOf("'github', 'git'");
    }

    public function down(): void
    {
        DB::table('integration_accounts')->where('provider', 'git')->delete();

        $this->allowSeveralOf("'github'");

        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropColumn('server');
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
