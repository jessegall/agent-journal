<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An account of a service that ships with the journal and one of a service its owner described follow other rules. A
 * column says which it is, and the database keeps it the same as whether a description is there.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->string('type')->default('shipped');
        });

        DB::statement("update integration_accounts set type = 'described' where definition is not null");

        DB::statement(<<<'SQL'
            alter table integration_accounts
                add constraint integration_accounts_described_has_definition
                check ((type = 'described') = (definition is not null))
            SQL);
    }

    public function down(): void
    {
        DB::statement(
            'alter table integration_accounts drop constraint integration_accounts_described_has_definition',
        );

        Schema::table('integration_accounts', static function (Blueprint $table): void {
            $table->dropColumn('type');
        });
    }
};
