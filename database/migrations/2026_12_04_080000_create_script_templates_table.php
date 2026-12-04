<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('script_templates', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->ulidMorphs('actor');
            $table->string('name');
            $table->text('description');
            $table->jsonb('script_source');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('script_templates');
    }
};
