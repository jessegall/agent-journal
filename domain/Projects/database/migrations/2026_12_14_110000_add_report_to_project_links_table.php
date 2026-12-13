<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gives a link the report that waits for the owner's confirmation, and the time its key was given out.
     */
    public function up(): void
    {
        Schema::table('project_links', function (Blueprint $table): void {
            $table->text('report_machine')->nullable();
            $table->text('report_folder')->nullable();
            $table->text('report_remote')->nullable();

            $table->timestampTz('key_issued_at')->nullable();
        });

        DB::table('project_links')->where('status', 'linked')->update(['key_issued_at' => DB::raw('code_expires_at')]);
    }
};
