<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_policy_approvals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->char('policy_digest', 64)->unique();
            $table->string('module_key', 64)->index();
            $table->json('snapshot');
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_policy_approvals');
    }
};
