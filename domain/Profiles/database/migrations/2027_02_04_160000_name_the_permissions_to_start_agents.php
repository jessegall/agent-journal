<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The permissions of a profile to start other agents, by the name they had.
     */
    private const array PERMISSIONS = [
        'canDispatchSubagents' => 'canStartAgents',
        'canDispatchNativeSubagents' => 'canStartNativeAgents',
    ];

    /**
     * Gives the permissions to start agents their new name; what a user chose stays.
     */
    public function up(): void
    {
        foreach (self::PERMISSIONS as $before => $after) {
            DB::update(
                'update profiles set access = (access - ?::text) || jsonb_build_object(?::text, access -> ?::text) '
                .'where jsonb_exists(access, ?::text)',
                [$before, $after, $before, $before],
            );
        }
    }
};
