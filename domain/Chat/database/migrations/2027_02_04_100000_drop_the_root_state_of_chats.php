<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Deletes the frames of the state that kept some agents from starting a chat, which holds for no agent any more.
     */
    public function up(): void
    {
        DB::table('actor_frames')->where('type', 'chat.root')->delete();
    }
};
