<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps with a terminal chat what its terminal registered with and the run that gave it, so the same registration sent
 * again gets the same run. The chats there are stay without it, and give no run to a start code sent again.
 */
return new class extends Migration
{
    /**
     * @return void
     */
    public function up(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->string('registration_digest', 64)->nullable();
            $table->ulid('registered_run_id')->nullable();
        });
    }

    /**
     * @return void
     */
    public function down(): void
    {
        Schema::table('terminal_chats', static function (Blueprint $table): void {
            $table->dropColumn(['registration_digest', 'registered_run_id']);
        });
    }
};
