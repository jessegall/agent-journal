<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds the tool each hook call is about, its type and the few words of its input that say what it does.
     */
    public function up(): void
    {
        Schema::table('driver_run_hook_calls', function (Blueprint $table): void {
            $table->string('tool_name', 128)->nullable();
            $table->string('tool_type', 16)->default('other');

            $table->text('detail')->nullable();
        });
    }
};
