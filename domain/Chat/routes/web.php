<?php

declare(strict_types=1);

use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Chat\Http\Controllers\DownloadChatUploadController;
use Domain\Chat\Http\Controllers\MoveChatTabController;
use Domain\Chat\Http\Controllers\OpenScriptChatController;
use Domain\Chat\Http\Controllers\ReadChatController;
use Domain\Chat\Http\Controllers\ShareChatUploadController;
use Domain\Chat\Http\Controllers\ShowFileContentController;
use Domain\Chat\Http\Controllers\StartScriptChatController;
use Domain\Chat\Http\Controllers\ToggleChatReactionController;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Illuminate\Support\Facades\Route;

Route::get('/files/{upload}/content', ShowFileContentController::class)->name('files.content');
Route::post('/chats', CreateChatController::class)->name('chats.store');
Route::post('/chats/{inbox}/messages', WriteChatMessageController::class)->name('chats.messages.store');
Route::post('/chats/{inbox}/read', ReadChatController::class)->name('chats.read');
Route::post('/chats/{inbox}/move', MoveChatTabController::class)->name('chats.move');
Route::post('/chats/{inbox}/close', CloseChatTabController::class)->name('chats.close');

Route::post('/chats/{inbox}/messages/{message}/reactions', ToggleChatReactionController::class)
    ->name('chats.messages.reactions');

Route::get('/chats/{inbox}/uploads/{upload}', DownloadChatUploadController::class)->name('chats.uploads.show');
Route::post('/chats/{inbox}/uploads/{upload}/share', ShareChatUploadController::class)->name('chats.uploads.share');

Route::get('/scripts/{script}/chat', OpenScriptChatController::class)->name('scripts.chat');
Route::post('/scripts/{script}/chat', StartScriptChatController::class)->name('scripts.chat.store');
