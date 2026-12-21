<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A mark can stand in the chat itself, outside the folded steps, and can open the record it is about.
     */
    public function up(): void
    {
        Schema::table('chat_marks', static function (Blueprint $table): void {
            $table->boolean('is_inline')->default(false);
            $table->string('opened_record')->nullable();
        });
    }
};
