<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array TABLES = ['integration_versions', 'integration_proposals'];

    /**
     * Gives every described service a row apart from the account it signs in with, and has its versions and proposals
     * name that row.
     */
    public function up(): void
    {
        Schema::create('described_services', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('account_id')->unique()->constrained('integration_accounts')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->jsonb('definition');
            $table->string('inbox_id', 26)->nullable();
            $table->jsonb('allowed_chats')->default('[]');
            $table->timestampsTz();
        });

        foreach (DB::table('integration_accounts')->where('type', 'described')->lazyById() as $account) {
            DB::table('described_services')->insert([
                'id' => Str::lower((string) Str::ulid()),
                'account_id' => $account->id,
                'version' => $account->version,
                'definition' => $account->definition,
                'inbox_id' => $account->inbox_id,
                'allowed_chats' => $account->allowed_chats,
                'created_at' => $account->created_at,
                'updated_at' => $account->updated_at,
            ]);
        }

        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->foreignUlid('service_id')->nullable()->constrained('described_services')->cascadeOnDelete();
            });

            DB::statement(<<<SQL
                update {$name} set service_id = service.id
                from described_services service
                where service.account_id = {$name}.account_id
                SQL);
        }

        Schema::table('integration_versions', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('account_id');
            $table->ulid('service_id')->nullable(false)->change();
            $table->unique(['service_id', 'number']);
        });

        Schema::table('integration_proposals', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('account_id');
            $table->index('service_id');
        });

        DB::statement(
            'alter table integration_accounts drop constraint integration_accounts_described_has_definition',
        );

        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropColumn(['type', 'version', 'definition', 'inbox_id', 'allowed_chats']);
        });
    }

    public function down(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('type')->default('shipped');
            $table->unsignedInteger('version')->default(1);
            $table->jsonb('definition')->nullable();
            $table->string('inbox_id', 26)->nullable();
            $table->jsonb('allowed_chats')->default('[]');
        });

        DB::statement(<<<'SQL'
            update integration_accounts set
                type = 'described',
                version = service.version,
                definition = service.definition,
                inbox_id = service.inbox_id,
                allowed_chats = service.allowed_chats
            from described_services service
            where service.account_id = integration_accounts.id
            SQL);

        DB::statement(<<<'SQL'
            alter table integration_accounts
                add constraint integration_accounts_described_has_definition
                check ((type = 'described') = (definition is not null))
            SQL);

        foreach (self::TABLES as $name) {
            Schema::table($name, static function (Blueprint $table): void {
                $table->foreignUlid('account_id')->nullable()->constrained('integration_accounts')->cascadeOnDelete();
            });

            DB::statement(<<<SQL
                update {$name} set account_id = service.account_id
                from described_services service
                where service.id = {$name}.service_id
                SQL);

            Schema::table($name, static function (Blueprint $table): void {
                $table->dropConstrainedForeignId('service_id');
            });
        }

        Schema::table('integration_versions', static function (Blueprint $table): void {
            $table->ulid('account_id')->nullable(false)->change();
            $table->unique(['account_id', 'number']);
        });

        Schema::drop('described_services');
    }
};
