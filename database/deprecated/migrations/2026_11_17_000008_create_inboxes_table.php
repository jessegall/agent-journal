<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inboxes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name', 64)->nullable()->unique();
            $table->string('label');
            $table->boolean('forwards_members')->default(false);
            $table->unsignedInteger('last_message_number')->default(0);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inboxes');
    }
};
