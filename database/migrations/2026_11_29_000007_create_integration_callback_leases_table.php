<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integration_callback_leases', function (Blueprint $table) {
            $table->ulid('id')->primary();
            // The Connect attempt the callback gateway is held open for; its foreign key comes with the attempt model.
            $table->ulid('attempt_id')->unique();
            $table->foreignUlid('share_gateway_configuration_id')->constrained('share_gateway_configurations')->restrictOnDelete();
            $table->unsignedInteger('endpoint_version')->nullable();
            $table->timestampTz('expires_at')->index();
            $table->timestampTz('released_at')->nullable()->index();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_callback_leases');
    }
};
