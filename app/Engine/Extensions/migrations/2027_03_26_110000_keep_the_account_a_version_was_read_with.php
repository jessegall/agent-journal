<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps whose account read the files of a version, for one that not anybody can read.
     */
    public function up(): void
    {
        Schema::table('extension_versions', function (Blueprint $table): void {
            $table->ulid('read_account_id')->nullable();
            $table->string('read_actor_id', 64)->nullable();
        });
    }
};
