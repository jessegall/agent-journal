<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('records', static function (Blueprint $table): void {
            $table->unsignedInteger('count')->default(0);
            $table->unsignedSmallInteger('tries')->nullable();
            $table->unsignedBigInteger('size')->nullable();
            $table->timestamp('seen_at', precision: 6)->useCurrent();
            $table->string('occurrence')->nullable();
            $table->unique('occurrence')->online();
            $table->comment('Records and when each was seen.');
        });
    }
};
