<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether the inbox is in the archive, out of the list of active ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inboxes', function (Blueprint $table): void {
            $table->boolean('is_archived')->default(false);
        });
    }
};
