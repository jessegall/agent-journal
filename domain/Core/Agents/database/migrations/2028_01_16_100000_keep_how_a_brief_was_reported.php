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
            $table->string('result_type', 64)->nullable();
            $table->string('result_id', 64)->nullable();
            $table->string('stopped_run_id', 64)->nullable();
        });
    }
};
