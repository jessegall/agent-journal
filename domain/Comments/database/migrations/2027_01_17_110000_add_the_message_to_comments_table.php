<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps which message of a chat a comment is about; none for a comment on any other record.
     */
    public function up(): void
    {
        Schema::table('comments', static function (Blueprint $table): void {
            $table->ulid('message_id')->nullable();
        });
    }
};
