<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tunnel waits on a one-time code while someone takes a sign-in over from their machine, and keeps where its sign-in
 * came from. Every sign-in so far came from the form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->string('origin', 16)->default('form');
            $table->string('code_digest', 64)->nullable()->unique();
            $table->timestampTz('code_expires_at')->useCurrent();
            $table->foreignUlid('code_actor_id')->nullable()->constrained('actors');
            $table->unsignedSmallInteger('machine_number')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('journal_tunnels', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('code_actor_id');
            $table->dropColumn(['origin', 'code_digest', 'code_expires_at', 'machine_number']);
        });
    }
};
