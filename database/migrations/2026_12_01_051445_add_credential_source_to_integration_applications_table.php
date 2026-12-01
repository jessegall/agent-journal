<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integration_applications', function (Blueprint $table) {
            $table->string('credential_source', 16)->default('oauth');
        });
    }

    public function down(): void
    {
        Schema::table('integration_applications', function (Blueprint $table) {
            $table->dropColumn('credential_source');
        });
    }
};
