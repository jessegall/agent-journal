<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new #[RunsBesideOldVersion('Makes an index online.')] class extends Migration
{
    /**
     * An index made while the journal runs cannot stand in a transaction.
     */
    public $withinTransaction = false;

    /**
     * Finds the memories that hold some words without reading the text of every one.
     */
    public function up(): void
    {
        Schema::table('memories', static function (Blueprint $table): void {
            $table->rawIndex('text gin_trgm_ops', 'memories_text_words_index')->algorithm('gin')->online();
        });
    }
};
