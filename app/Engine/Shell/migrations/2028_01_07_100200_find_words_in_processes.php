<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('Makes two indexes online.')] class extends Migration
{
    /**
     * An index made while the journal runs cannot stand in a transaction.
     */
    public $withinTransaction = false;

    /**
     * Finds the processes that hold some words without reading the name and command of every one.
     */
    public function up(): void
    {
        Schema::table('processes', static function (Blueprint $table): void {
            $table->rawIndex('name gin_trgm_ops', 'processes_name_words_index')->algorithm('gin')->online();
            $table->rawIndex('command gin_trgm_ops', 'processes_command_words_index')->algorithm('gin')->online();
        });
    }
};
