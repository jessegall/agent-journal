<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps with each attempt the digest of the protected files of the image it made.
     */
    public function up(): void
    {
        Schema::table('toolkit_attempts', static function (Blueprint $table): void {
            $table->string('seal_digest', 64)->nullable();
        });
    }
};
