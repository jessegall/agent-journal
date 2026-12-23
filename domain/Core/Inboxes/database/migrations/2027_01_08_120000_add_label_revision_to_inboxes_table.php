<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds how often an inbox was given a name, so a name thought up meanwhile never replaces a newer one.
     */
    public function up(): void
    {
        Schema::table('inboxes', static function (Blueprint $table): void {
            $table->unsignedInteger('label_revision')->default(0);
        });
    }
};
