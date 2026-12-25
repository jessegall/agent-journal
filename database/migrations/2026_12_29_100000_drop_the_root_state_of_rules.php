<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Deletes the frames of the state that sent the rules, which an agent now reads in its overview.
     */
    public function up(): void
    {
        DB::table('actor_frames')->where('type', 'rules.root')->delete();
    }
};
