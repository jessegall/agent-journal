<?php

declare(strict_types=1);

use App\Engine\Domains\Contracts\WrittenText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who is still writing a document that is not published yet; every document from before is published. A draft starts
 * without a title.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->string('drafter_id', 64)->nullable()->index();
            $table->string('title', 200)->default(WrittenText::EMPTY_TEXT)->change();
        });
    }
};
