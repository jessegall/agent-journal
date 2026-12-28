<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Finds the newest comments on a record, and the answers to a comment.
     */
    public function up(): void
    {
        Schema::table('comments', static function (Blueprint $table): void {
            $table->index(['record', 'number']);
            $table->index('parent_comment_id');
        });
    }
};
