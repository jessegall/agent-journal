<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One repository being cloned into a folder: waiting, cloned or failed, and the project it became once cloned. Its
 * number comes from a sequence of its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE SEQUENCE repository_imports_number_seq START WITH 1');

        Schema::create('repository_imports', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64)->index();
            $table->unsignedBigInteger('number')->unique();
            $table->foreignUlid('account_id')->constrained('integration_accounts')->cascadeOnDelete();

            $table->string('repository', 200);
            $table->string('folder', 400);
            $table->string('status', 16);

            $table->ulid('project_id')->nullable();
            $table->timestampsTz();
        });

        DB::statement('ALTER SEQUENCE repository_imports_number_seq OWNED BY repository_imports.number');
    }
};
