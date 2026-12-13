<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Refuses the drafts that wait for an answer in text, which is no longer read.
     */
    public function up(): void
    {
        DB::table('drafts')->where('status', 'waiting')->update([
            'status' => 'refused',
            'refusal' => 'The journal was updated while the agent drafted. Start again.',
        ]);
    }
};
