<?php

declare(strict_types=1);

use Domain\Chat\Http\Controllers\AnswerChatQuestionController;
use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Chat\Http\Controllers\DownloadChatUploadController;
use Domain\Chat\Http\Controllers\ReadChatController;
use Domain\Chat\Http\Controllers\ShareChatUploadController;
use Domain\Chat\Http\Controllers\ToggleChatReactionController;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Chat\Http\Pages\FilesIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/chats', ChatsIndexPage::class)->name('chats.index');
Route::page('/files', FilesIndexPage::class)->name('files.index');
Route::page('/chats/new', ChatNewPage::class)->name('chats.new');
Route::post('/chats', CreateChatController::class)->name('chats.store');
Route::page('/chats/{inbox}', ChatShowPage::class)->name('chats.show');
Route::post('/chats/{inbox}/messages', WriteChatMessageController::class)->name('chats.messages.store');
Route::post('/chats/{inbox}/read', ReadChatController::class)->name('chats.read');
Route::post('/chats/{inbox}/close', CloseChatTabController::class)->name('chats.close');

Route::post('/chats/{inbox}/messages/{message}/reactions', ToggleChatReactionController::class)
    ->name('chats.messages.reactions');

Route::get('/chats/{inbox}/uploads/{upload}', DownloadChatUploadController::class)->name('chats.uploads.show');
Route::post('/chats/{inbox}/uploads/{upload}/share', ShareChatUploadController::class)->name('chats.uploads.share');

Route::post('/chats/{inbox}/questions/{question}/answer', AnswerChatQuestionController::class)
    ->name('chats.questions.answer');
