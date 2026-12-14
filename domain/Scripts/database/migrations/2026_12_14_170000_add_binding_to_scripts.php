<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The record a script belongs to, such as a profile: both empty for a script of everybody, both set for one of a
 * record, and set only when the script is created.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scripts', function (Blueprint $table): void {
            $table->string('binding_type', 64)->default('');
            $table->string('binding_id', 64)->default('');

            $table->index(['binding_type', 'binding_id']);
        });
    }
};
