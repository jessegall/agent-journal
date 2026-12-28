<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Makes the payload a text, as Laravel does: a job with private properties holds characters Postgres reads in no JSON.
     */
    public function up(): void
    {
        Schema::table('failed_jobs', function (Blueprint $table): void {
            $table->longText('payload')->change();
        });
    }
};
