<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->jsonb('arrangement')->default('[]');
        });
    }

    public function down(): void
    {
        Schema::table('toolkit_selections', static function (Blueprint $table): void {
            $table->dropColumn('arrangement');
        });
    }
};
