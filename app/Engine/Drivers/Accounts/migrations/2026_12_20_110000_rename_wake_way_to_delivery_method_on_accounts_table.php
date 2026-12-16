<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the column for how a waiting message reaches a terminal program its delivery method.
     */
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table): void {
            $table->renameColumn('wake_way', 'delivery_method');
        });
    }
};
