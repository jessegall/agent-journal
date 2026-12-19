<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The line a user runs says itself whether the journal opens after the link.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->dropColumn('starts_chat');
        });
    }
};
