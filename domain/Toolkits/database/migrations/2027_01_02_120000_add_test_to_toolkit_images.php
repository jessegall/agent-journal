<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps an image's last test of a tool: the selection it built and the toolkit it tested.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->string('test_digest', 64)->nullable();
            $table->string('test_toolkit', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('toolkit_images', static function (Blueprint $table): void {
            $table->dropColumn(['test_digest', 'test_toolkit']);
        });
    }
};
