<?php

declare(strict_types=1);

use App\Engine\Domains\Contracts\WrittenText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A shipped profile keeps a digest of each part, so what a user changed stays. An image or a left out instruction that a
 * shipped one already has counts as the user's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->jsonb('shipped_digests')->default('{}');
            $table->jsonb('offered_digests')->default('{}');
            $table->jsonb('changed_parts')->default('[]');
            $table->jsonb('replaced_parts')->default('{}');
            $table->timestampTz('removed_at')->nullable();
        });

        $this->keepAsChanged('image', WrittenText::EMPTY_TEXT, 'toolkit_image_id is not null');
        $this->keepAsChanged('instructions', '[]', "excluded_instructions::text <> '[]'");
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table): void {
            $table->dropColumn(['shipped_digests', 'offered_digests', 'changed_parts', 'replaced_parts', 'removed_at']);
        });
    }

    /**
     * Notes what was shipped for the part of the shipped profiles that have another value, so that value stays.
     */
    private function keepAsChanged(string $part, string $shipped, string $condition): void
    {
        DB::update(
            "update profiles set shipped_digests = shipped_digests || jsonb_build_object(?::text, ?::text),"
            ." changed_parts = changed_parts || jsonb_build_array(?::text)"
            ." where shipped_key is not null and {$condition}",
            [$part, hash('sha256', $shipped), $part],
        );
    }
};
