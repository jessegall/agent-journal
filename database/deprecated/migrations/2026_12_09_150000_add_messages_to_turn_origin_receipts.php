<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turn_origin_receipts', function (Blueprint $table): void {
            $table->foreignUlid('message_id')->nullable()->constrained('messages')->nullOnDelete();
            $table->foreignUlid('inbox_id')->nullable()->constrained('inboxes')->nullOnDelete();
            $table->unsignedBigInteger('message_number')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('turn_origin_receipts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('message_id');
            $table->dropConstrainedForeignId('inbox_id');
            $table->dropColumn('message_number');
        });
    }
};
