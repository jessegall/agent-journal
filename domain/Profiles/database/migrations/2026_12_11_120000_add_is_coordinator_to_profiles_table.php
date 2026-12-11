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
        Schema::table('profiles', function (Blueprint $table): void {
            $table->boolean('is_coordinator')->default(false)->after('brief');
        });

        DB::table('profiles')->where('name', 'Coordinator')->update(['is_coordinator' => true]);
    }
};
