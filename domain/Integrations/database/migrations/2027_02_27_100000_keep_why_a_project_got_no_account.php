<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why the account last chosen for a project was refused; empty when none was.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_github_accounts', static function (Blueprint $table): void {
            $table->string('refusal', 40)->nullable();
        });
    }
};
