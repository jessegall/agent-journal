<?php

declare(strict_types=1);

use App\Engine\Domains\Contracts\WrittenText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Who is still writing a skill that is not published yet, and which version its text is; every one from before is published.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skills', function (Blueprint $table): void {
            $table->string('drafter_id', 64)->nullable()->index();
            $table->unsignedInteger('text_version')->default(1);
            $table->string('name', 120)->default(WrittenText::EMPTY_TEXT)->change();
            $table->text('body')->default(WrittenText::EMPTY_TEXT)->change();
            $table->string('description', 400)->default(WrittenText::EMPTY_TEXT)->change();
        });
    }
};
