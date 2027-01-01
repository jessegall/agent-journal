<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->string('origin_type', 64)->nullable();
            $table->string('origin_id', 64)->nullable();
            $table->integer('origin_holder_revision')->nullable();
        });
    }
};
