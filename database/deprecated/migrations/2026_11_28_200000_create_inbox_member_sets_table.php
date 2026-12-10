<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_member_sets', function (Blueprint $table) {
            $table->char('member_key', 64)->primary();
            $table->foreignUlid('inbox_id')->unique()->constrained('inboxes')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_member_sets');
    }
};
