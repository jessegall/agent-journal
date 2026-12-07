<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('profile_revisions', 'instances')) {
            Schema::table('profile_revisions', static function (Blueprint $table): void {
                $table->dropColumn('instances');
            });
        }
    }

    public function down(): void {}
};
