<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Deletes the runs stored before runs kept their driver and makes every run name one.
     */
    public function up(): void
    {
        DB::table('driver_runs')->where('driver', '')->delete();

        Schema::table('driver_runs', function (Blueprint $table): void {
            $table->string('driver', 64)->default(null)->change();
        });
    }
};
