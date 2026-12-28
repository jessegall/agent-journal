<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets an import have no commit, as an empty repository has none.
     */
    public function up(): void
    {
        Schema::table('repository_imports', static function (Blueprint $table): void {
            $table->string('commit', 64)->nullable()->change();
        });
    }
};
