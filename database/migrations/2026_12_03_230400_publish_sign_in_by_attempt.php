<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->ulid('credential_generation')->nullable();
        });
        Schema::table('sign_in_attempts', function (Blueprint $table): void {
            $table->timestampTz('cleaned_at')->nullable();
            $table->timestampTz('credentials_pruned_at')->nullable();
        });
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->string('credential_folder')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('session_turns', function (Blueprint $table): void {
            $table->dropColumn('credential_folder');
        });
        Schema::table('sign_in_attempts', function (Blueprint $table): void {
            $table->dropColumn(['cleaned_at', 'credentials_pruned_at']);
        });
        Schema::table('accounts', function (Blueprint $table): void {
            $table->dropColumn('credential_generation');
        });
    }
};
