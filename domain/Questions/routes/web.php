<?php

declare(strict_types=1);

use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\Http\Pages\QuestionsIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/questions', QuestionsIndexPage::class)->name('questions.index');
Route::get('/questions/{question}', QuestionShowPage::class)->name('questions.show');
