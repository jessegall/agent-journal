<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The verification a stop waits on is a stop verification: its table and the column of each condition result that
 * points at it say so.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('stop_checks', 'stop_verifications');
        Schema::table('stop_condition_results', function (Blueprint $table): void {
            $table->renameColumn('stop_check_id', 'stop_verification_id');
        });
    }
};
