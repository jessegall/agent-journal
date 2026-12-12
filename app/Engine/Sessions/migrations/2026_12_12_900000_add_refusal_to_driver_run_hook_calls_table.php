<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds why the journal refused a hook call.
     */
    public function up(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->text('refusal')->nullable();
        });
    }
};
