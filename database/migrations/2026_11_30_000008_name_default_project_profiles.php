<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'journal-main' => 'Plan coordinator',
            'journal-worker' => 'Assigned worker',
            'journal-code-reviewer' => 'Code reviewer',
        ] as $key => $label) {
            DB::table('profiles')->where('key', $key)->where('label', $key)->update(['label' => $label]);
        }
    }
};
