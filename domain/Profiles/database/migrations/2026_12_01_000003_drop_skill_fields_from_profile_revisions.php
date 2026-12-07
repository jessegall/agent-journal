<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profile_revisions', function (Blueprint $table) {
            $table->dropColumn(['skill_allowlist', 'required_skills']);
        });
    }

    public function down(): void
    {
        Schema::table('profile_revisions', function (Blueprint $table) {
            $table->json('skill_allowlist')->nullable();
            $table->json('required_skills');
        });
    }
};
