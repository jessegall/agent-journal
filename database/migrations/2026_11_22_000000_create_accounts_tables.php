<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An account of one driver: its login lives as a file in the account's folder on the accounts volume.
        Schema::create('accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('driver', 64)->index();
            $table->string('label', 80);
            $table->unsignedInteger('name_revision')->default(1);
            $table->string('sign_in_method', 32);
            $table->string('start_model', 120)->nullable();
            $table->string('start_effort', 32)->nullable();
            $table->boolean('is_start_default')->default(false);
            $table->timestampsTz();
        });

        // One sign-in of a driver by a method: for a new account, or again for a saved one. A login run in a container
        // shows its challenge (an address and a code) until it ends; a pasted login waits for its secret.
        Schema::create('sign_in_attempts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('driver', 64);
            $table->string('method', 32);
            $table->ulid('account_id')->nullable()->index();
            $table->ulid('result_account_id')->nullable();
            $table->string('status', 16)->index();
            $table->string('address', 2000)->nullable();
            $table->string('code', 200)->nullable();
            $table->string('container_id', 128)->nullable();
            $table->string('refusal', 500)->nullable();
            $table->timestampTz('expires_at', 6);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sign_in_attempts');
        Schema::dropIfExists('accounts');
    }
};
