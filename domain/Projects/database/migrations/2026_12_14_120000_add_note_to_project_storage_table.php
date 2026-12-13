<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives a storage the plain words that say why it stands as it does, and room for its longer statuses.
     */
    public function up(): void
    {
        Schema::table('project_storage', function (Blueprint $table): void {
            $table->text('note')->default('');

            $table->string('status', 32)->change();
        });
    }
};
