<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every agent without an effort the medium effort and makes every agent name one.
     */
    public function up(): void
    {
        DB::table('agents')->whereNull('effort')->update(['effort' => 'medium']);

        Schema::table('agents', function (Blueprint $table): void {
            $table->string('effort', 16)->nullable(false)->change();
        });
    }
};
