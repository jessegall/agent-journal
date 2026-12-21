<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which skills come with the journal, and the digest of the text it wrote last, so a text a user changed stays theirs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->string('shipped_key', 120)->nullable()->unique();
            $table->string('shipped_digest', 64)->nullable();
        });
    }
};
