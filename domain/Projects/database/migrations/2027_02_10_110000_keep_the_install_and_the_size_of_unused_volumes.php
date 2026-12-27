<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds which installation of the journal made an unused volume, read from its label, and how many bytes it holds.
     */
    public function up(): void
    {
        Schema::table('unused_volumes', function (Blueprint $table): void {
            $table->string('installation_id')->nullable()->index();
            $table->unsignedBigInteger('size_bytes')->nullable();
        });

        DB::statement("update unused_volumes set installation_id = inspection->'labels'->>'journal.installation'");
    }
};
