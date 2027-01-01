<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Keeps who wrote a later revision of a toolkit, and marks a proposal of lines that stand in the catalogue already.
     */
    public function up(): void
    {
        Schema::table('toolkit_revisions', static function (Blueprint $table): void {
            $table->string('actor_id', 64)->nullable();
        });

        Schema::table('toolkit_image_proposals', static function (Blueprint $table): void {
            $table->boolean('is_stored')->default(false);
        });
    }
};
