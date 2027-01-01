<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps with each attempt which paths of the image the digest of its seal was read from.
     */
    public function up(): void
    {
        Schema::table('toolkit_attempts', static function (Blueprint $table): void {
            $table->text('seal_paths')->nullable();
        });
    }
};
