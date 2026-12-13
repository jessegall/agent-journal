<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives each skill the digest of the text an agent reads of it and who wrote it last, its owner for those there are.
     */
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->string('text_digest', 64)->nullable();

            $table->ulid('text_actor_id')->nullable();
        });

        DB::statement("update skills set text_digest = encode(sha256(convert_to(name || E'\\n' || description || E'\\n' || body, 'UTF8')), 'hex'), text_actor_id = actor_id");
    }
};
