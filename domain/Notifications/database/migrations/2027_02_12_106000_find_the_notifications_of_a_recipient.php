<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the newest notifications of a recipient, which each page shows with how many are unread.
     */
    public function up(): void
    {
        Schema::table('notifications', static function (Blueprint $table): void {
            $table->index(['recipient', 'number']);
        });
    }
};
