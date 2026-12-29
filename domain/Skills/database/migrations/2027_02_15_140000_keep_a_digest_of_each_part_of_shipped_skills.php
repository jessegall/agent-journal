<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A shipped skill keeps a digest of each part, so what a user changed stays. The one digest of its text is worked out
 * again from the skill and goes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->jsonb('shipped_digests')->default('{}');
            $table->jsonb('offered_digests')->default('{}');
            $table->jsonb('changed_parts')->default('[]');
            $table->jsonb('replaced_parts')->default('{}');
            $table->timestampTz('removed_at')->nullable();
            $table->dropColumn('shipped_digest');
        });
    }

    public function down(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->dropColumn(['shipped_digests', 'offered_digests', 'changed_parts', 'replaced_parts', 'removed_at']);
            $table->string('shipped_digest')->nullable();
        });
    }
};
