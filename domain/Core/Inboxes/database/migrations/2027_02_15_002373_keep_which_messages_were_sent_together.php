<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One message for several agents is a message in the inbox of each. All of them keep the same id, so a chat shows them
 * as one. A message from before keeps none.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('messages', static function (Blueprint $table): void {
            $table->string('bulk_id', 64)->nullable();
        });
    }
};
