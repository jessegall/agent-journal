<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A classified program may carry the reader that turns its output into a result, written by an agent when it likes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shell_command_classifications', function (Blueprint $table): void {
            $table->json('reader')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shell_command_classifications', function (Blueprint $table): void {
            $table->dropColumn('reader');
        });
    }
};
