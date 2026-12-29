<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Notes on each artifact whether a file of a chat is in it, as only a person shares such a one.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('artifacts', function (Blueprint $table): void {
            $table->boolean('holds_chat_file')->default(false);
        });

        $fromChat = DB::table('artifact_files')->whereNotNull('upload_id')->whereNotNull('version_id')->select('artifact_id');

        DB::table('artifacts')->whereIn('id', $fromChat)->update(['holds_chat_file' => true]);
    }
};
