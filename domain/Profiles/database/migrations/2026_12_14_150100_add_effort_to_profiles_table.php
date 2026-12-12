<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->string('effort', 32)->default('medium');
        });
    }

    public function down(): void
    {
        Schema::dropColumns('profiles', 'effort');
    }
};
