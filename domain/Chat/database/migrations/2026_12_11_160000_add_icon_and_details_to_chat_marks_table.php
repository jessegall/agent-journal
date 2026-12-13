<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A chat mark's own icon, such as a memory's, and the details its dialog shows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_marks', function (Blueprint $table): void {
            $table->string('icon', 32)->nullable();

            $table->jsonb('details')->default('[]');
        });
    }
};
