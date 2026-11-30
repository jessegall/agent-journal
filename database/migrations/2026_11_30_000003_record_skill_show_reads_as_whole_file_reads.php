<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Agents read skills through their driver alone: a read once proven by skill:show printed the whole skill, as a
        // whole read of its file does.
        DB::table('skill_reads')->where('evidence', 'skill-show')->update(['evidence' => 'full-file-read']);
    }
};
