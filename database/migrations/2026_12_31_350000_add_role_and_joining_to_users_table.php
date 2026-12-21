<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lets an owner add and delete users: everyone so far has joined, and the first user is the owner.
     */
    public function up(): void
    {
        Schema::table('users', static function (Blueprint $table): void {
            $table->boolean('is_owner')->default(false);
            $table->timestampTz('joined_at')->nullable();
        });

        DB::table('users')->update(['joined_at' => DB::raw('coalesce(created_at, now())')]);

        $firstUserId = DB::table('users')->orderBy('created_at')->orderBy('id')->value('id');

        DB::table('users')->where('id', $firstUserId)->update(['is_owner' => true]);
    }
};
