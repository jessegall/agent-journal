<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Keeps the chat an agent worked in when it set an automation in another one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('automations', static function (Blueprint $table): void {
            $table->string('set_from')->nullable();
        });
    }
};
