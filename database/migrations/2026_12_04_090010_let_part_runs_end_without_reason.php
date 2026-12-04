<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Only a part whose exit is unavailable says why; every other end carries no reason rather than a blank one.
        Schema::table('part_runs', function (Blueprint $table): void {
            $table->string('end_reason')->nullable()->default(null)->change();
        });

        DB::table('part_runs')->where('end_reason', '')->update(['end_reason' => null]);
    }
};
