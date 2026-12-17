<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A link remembers whether its script starts a chat in the folder once it linked it.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->boolean('starts_chat')->default(false);
        });
    }
};
