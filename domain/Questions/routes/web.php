<?php

declare(strict_types=1);

use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\Http\Pages\QuestionsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/questions', QuestionsIndexPage::class)->name('questions.index');
Route::page('/questions/{question}', QuestionShowPage::class)->name('questions.show');
