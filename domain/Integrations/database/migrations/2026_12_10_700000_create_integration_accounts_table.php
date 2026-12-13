<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An actor's account with an outside service. While it waits it holds the digest of its one-time code; once connected
 * it holds the service's login and the reference of the sealed token. Its number comes from a sequence of its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE integration_accounts_number_seq START WITH 1');

        Schema::create('integration_accounts', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->unsignedBigInteger('number')->unique();

            $table->string('provider', 32);
            $table->string('status', 16);
            $table->string('code_digest', 64)->nullable()->unique();

            $table->timestampTz('code_expires_at');

            $table->string('login', 120)->nullable();
            $table->string('remote_id', 64)->nullable();
            $table->string('secret_ref', 120)->nullable();

            $table->timestampsTz();

            $table->unique(['actor_id', 'provider']);
        });

        DB::statement('ALTER SEQUENCE integration_accounts_number_seq OWNED BY integration_accounts.number');
    }
};
