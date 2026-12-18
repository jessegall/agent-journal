<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the column that refers to the sealed token secret_reference.
     */
    public function up(): void
    {
        Schema::table('integration_accounts', function (Blueprint $table): void {
            $table->renameColumn('secret_ref', 'secret_reference');
        });
    }
};
