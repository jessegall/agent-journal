<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A run keeps the model its driver last said it runs on.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->string('reported_model')->nullable();
        });
    }
};
