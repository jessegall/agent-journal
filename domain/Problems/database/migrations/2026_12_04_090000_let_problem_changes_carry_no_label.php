<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A change that announces nothing, such as a change of preferences, has no label rather than a blank one.
        Schema::table('problem_changes', function (Blueprint $table): void {
            $table->string('label', 200)->nullable()->change();
        });

        DB::table('problem_changes')->where('label', '')->update(['label' => null]);
    }
};
