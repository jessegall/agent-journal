<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('box_org_teams', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('name')->index('box_org_teams_name_index');
        });
    }
};
