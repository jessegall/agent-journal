<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Names the comment a comment replies to replies_to_comment_id.
     */
    public function up(): void
    {
        Schema::table('comments', function (Blueprint $table): void {
            $table->renameColumn('answers_comment_id', 'replies_to_comment_id');
        });
    }
};
