<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the reply that settled a message, and when it was settled.
     */
    public function up(): void
    {
        Schema::table('message_receipts', function (Blueprint $table): void {
            $table->renameColumn('answer_id', 'reply_id');
            $table->renameColumn('answered_at', 'settled_at');
        });
    }
};
