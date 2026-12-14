<?php

declare(strict_types=1);

use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Chat\Http\Controllers\DownloadChatUploadController;
use Domain\Chat\Http\Controllers\OpenScriptChatController;
use Domain\Chat\Http\Controllers\ReadChatController;
use Domain\Chat\Http\Controllers\ShareChatUploadController;
use Domain\Chat\Http\Controllers\ShowFileContentController;
use Domain\Chat\Http\Controllers\StartScriptChatController;
use Domain\Chat\Http\Controllers\ToggleChatReactionController;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Domain\Chat\Http\Pages\ChatActivityPage;
use Domain\Chat\Http\Pages\ChatFileEditsPage;
use Domain\Chat\Http\Pages\ChatNewPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Chat\Http\Pages\ChatsIndexPage;
use Domain\Chat\Http\Pages\ChatSubagentsPage;
use Domain\Chat\Http\Pages\ChatTerminalPage;
use Domain\Chat\Http\Pages\FileShowPage;
use Domain\Chat\Http\Pages\FilesIndexPage;
use Domain\Chat\Http\Pages\ScriptChatPage;
use Domain\Chat\Http\Pages\ScriptChatStartPage;
use Illuminate\Support\Facades\Route;

Route::page('/chats', ChatsIndexPage::class)->name('chats.index');
Route::page('/files', FilesIndexPage::class)->name('files.index');
Route::page('/files/{upload}', FileShowPage::class)->name('files.show');
Route::get('/files/{upload}/content', ShowFileContentController::class)->name('files.content');
Route::page('/chats/new', ChatNewPage::class)->name('chats.new');
Route::post('/chats', CreateChatController::class)->name('chats.store');
Route::page('/chats/{inbox}', ChatShowPage::class)->name('chats.show');
Route::page(ChatActivityPage::ROUTE, ChatActivityPage::class)->name(ChatActivityPage::route());
Route::page(ChatSubagentsPage::ROUTE, ChatSubagentsPage::class)->name(ChatSubagentsPage::route());
Route::page(ChatTerminalPage::ROUTE, ChatTerminalPage::class)->name(ChatTerminalPage::route());
Route::page(ChatFileEditsPage::ROUTE, ChatFileEditsPage::class)->name(ChatFileEditsPage::route());
Route::post('/chats/{inbox}/messages', WriteChatMessageController::class)->name('chats.messages.store');
Route::post('/chats/{inbox}/read', ReadChatController::class)->name('chats.read');
Route::post('/chats/{inbox}/close', CloseChatTabController::class)->name('chats.close');

Route::post('/chats/{inbox}/messages/{message}/reactions', ToggleChatReactionController::class)
    ->name('chats.messages.reactions');

Route::get('/chats/{inbox}/uploads/{upload}', DownloadChatUploadController::class)->name('chats.uploads.show');
Route::post('/chats/{inbox}/uploads/{upload}/share', ShareChatUploadController::class)->name('chats.uploads.share');

Route::get('/scripts/{script}/chat', OpenScriptChatController::class)->name('scripts.chat');
Route::post('/scripts/{script}/chat', StartScriptChatController::class)->name('scripts.chat.store');
Route::page('/scripts/{script}/chat/start', ScriptChatStartPage::class)->name('scripts.chat.start');
Route::page('/scripts/{script}/chat/{inbox}', ScriptChatPage::class)->name('scripts.chat.show');
