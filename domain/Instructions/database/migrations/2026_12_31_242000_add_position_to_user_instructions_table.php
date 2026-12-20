<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The place of an instruction among the others agents read; those there are now keep the order they were made in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_instructions', function (Blueprint $table): void {
            $table->double('position')->default(0);
        });

        foreach (DB::table('user_instructions')->orderBy('id')->pluck('id') as $index => $id) {
            DB::table('user_instructions')->where('id', $id)->update(['position' => $index + 1]);
        }
    }
};
