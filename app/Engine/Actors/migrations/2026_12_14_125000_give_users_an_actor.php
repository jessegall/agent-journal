<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives every user an actor with the id and the name of the user, as every agent has one; a name of a user may be longer than one of an agent.
     */
    public function up(): void
    {
        Schema::table('actors', function (Blueprint $table): void {
            $table->string('name')->nullable()->change();
        });

        foreach (DB::table('users')->get(['id', 'name', 'created_at', 'updated_at']) as $user) {
            DB::table('actors')->insertOrIgnore([
                'id' => $user->id,
                'name' => $user->name,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ]);
        }
    }
};
