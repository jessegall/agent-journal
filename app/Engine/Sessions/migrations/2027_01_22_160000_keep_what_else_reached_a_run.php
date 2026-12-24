<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps the subjects of other work whose messages reached the turn a run is in, such as those of another chat.
     */
    public function up(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->json('added_subjects')->default('[]');
        });
    }

    /**
     * Takes the column away.
     */
    public function down(): void
    {
        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->dropColumn('added_subjects');
        });
    }
};
