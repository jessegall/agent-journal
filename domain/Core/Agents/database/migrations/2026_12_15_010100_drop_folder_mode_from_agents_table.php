<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Takes the folder mode off the agents: the Projects domain keeps the folder an agent works in.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->dropColumn('folder_mode');
        });
    }
};
