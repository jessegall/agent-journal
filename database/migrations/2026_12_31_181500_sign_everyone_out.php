<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    /**
     * Deletes the recordings of requests a development tool made, which held sign-in cookies, and has every browser that
     * stayed signed in sign in again.
     */
    public function up(): void
    {
        File::deleteDirectory(storage_path('inertia-devtools'));

        DB::table('users')->update(['remember_token' => null]);
    }
};
