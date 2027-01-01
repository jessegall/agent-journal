<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('agent_assignments', static function (Blueprint $table): void {
            $table->index(['origin_type', 'origin_id'])->online();
        });
    }
};
