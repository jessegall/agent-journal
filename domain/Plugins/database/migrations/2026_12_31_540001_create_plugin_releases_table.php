<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One exact release of a plugin: its version, the commit it was built from, the versions of its manifest and protocol,
 * the digest that pins it, its manifest, the capabilities the owner approved, and when it was approved or revoked. Its
 * contents never change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plugin_releases', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('plugin_id')->constrained('plugins')->cascadeOnDelete();
            $table->string('version', 64);
            $table->string('commit', 64)->nullable();
            $table->unsignedInteger('manifest_version');
            $table->unsignedInteger('protocol_version');
            $table->string('digest', 128);
            $table->json('manifest');
            $table->json('capabilities');
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->unique(['plugin_id', 'version']);
            $table->unique(['plugin_id', 'digest']);
        });
    }
};
