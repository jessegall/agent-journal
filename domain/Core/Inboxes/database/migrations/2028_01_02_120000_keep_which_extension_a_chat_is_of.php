<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps which extension a chat is of, and whether it stands in the lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inboxes', function (Blueprint $table): void {
            $table->string('made_by_extension')->nullable();
            $table->boolean('is_unlisted')->default(false);
        });
    }
};
