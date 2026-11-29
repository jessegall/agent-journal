<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_import_bindings', function (Blueprint $table) {
            // An import through an account has one binding; an anonymous import has none.
            $table->foreignUlid('import_id')->primary()->constrained('project_imports')->restrictOnDelete();
            $table->foreignUlid('integration_account_id')->constrained('integration_accounts')->restrictOnDelete();
            $table->string('issuer', 2048);
            $table->string('subject_id', 255);
            $table->string('instance', 2048);
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_import_bindings');
    }
};
