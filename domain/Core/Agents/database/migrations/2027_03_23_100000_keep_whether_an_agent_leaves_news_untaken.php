<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An agent keeps whether it is shown as taking none of its news.
     */
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->boolean('is_news_untaken')->default(false);
        });
    }
};
