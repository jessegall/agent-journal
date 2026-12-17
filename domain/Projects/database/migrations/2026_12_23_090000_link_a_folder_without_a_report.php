<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A folder is linked as soon as the person who got the link command says yes in their terminal, so a link keeps no
     * report that waits for the owner; a link that waited on one waits on its code again.
     */
    public function up(): void
    {
        DB::table('project_links')->where('status', 'reported')->update(['status' => 'waiting']);

        Schema::table('project_links', function (Blueprint $table): void {
            $table->dropColumn(['report_machine', 'report_folder', 'report_remote']);
        });
    }
};
