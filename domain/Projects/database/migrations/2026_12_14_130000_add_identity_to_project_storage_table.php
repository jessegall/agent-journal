<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives a folder the device and inode it had when it was checked, so another folder in its place is seen.
     */
    public function up(): void
    {
        Schema::table('project_storage', function (Blueprint $table): void {
            $table->string('identity', 64)->nullable();
        });
    }
};
