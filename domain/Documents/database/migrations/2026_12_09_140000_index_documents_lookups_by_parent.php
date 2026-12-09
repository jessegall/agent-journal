<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A document's closes and retained drafts are found by indexes that lead with the document.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('document_closes', function (Blueprint $table): void {
            $table->index('document_id');
        });

        Schema::table('retained_drafts', function (Blueprint $table): void {
            $table->index('document_id');
        });
    }
};
