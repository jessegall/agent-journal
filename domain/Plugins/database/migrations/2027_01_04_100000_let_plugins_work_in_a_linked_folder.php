<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets a project's choice of a plugin and a check run name no checkout, which stands for the folder on a computer
     * the project is linked to. A choice and a run made before keep the checkout they name.
     */
    public function up(): void
    {
        Schema::table('project_plugins', function (Blueprint $table): void {
            $table->string('checkout_id', 26)->nullable()->change();
        });

        Schema::table('plugin_check_runs', function (Blueprint $table): void {
            $table->string('checkout_id', 26)->nullable()->change();
        });
    }
};
