<?php

declare(strict_types=1);

use Domain\Chat\Enums\ChatTabSide;
use Domain\Chat\Http\Controllers\ChatReactionController;
use Domain\Chat\Http\Controllers\CloseChatController;
use Domain\Chat\Http\Controllers\CloseChatTabsController;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Chat\Http\Controllers\DownloadChatUploadController;
use Domain\Chat\Http\Controllers\LeaveWaitingChatPageController;
use Domain\Chat\Http\Controllers\MarkWaitingChatPageController;
use Domain\Chat\Http\Controllers\MoveChatTabController;
use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Chat\Http\Controllers\OpenChatMessageController;
use Domain\Chat\Http\Controllers\OpenLastChatController;
use Domain\Chat\Http\Controllers\PlaceChatCardController;
use Domain\Chat\Http\Controllers\ReadChatMessagesController;
use Domain\Chat\Http\Controllers\ReportLostMessageController;
use Domain\Chat\Http\Controllers\ShowFileContentController;
use Domain\Chat\Http\Controllers\UpdateChatAgentController;
use Domain\Chat\Http\Controllers\UpdateChatSettingsController;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Domain\Chat\Http\Middleware\GuardChat;
use Illuminate\Support\Facades\Route;

Route::get('/files/{upload}/content', ShowFileContentController::class)->name('files.content');
Route::get('/last-chat', OpenLastChatController::class)->name('chats.last');
Route::post('/chats', CreateChatController::class)->name('chats.store');
Route::post('/waiting-chat-page', MarkWaitingChatPageController::class)->name('waitingChatPage.mark');
Route::post('/waiting-chat-page/leave', LeaveWaitingChatPageController::class)->name('waitingChatPage.leave');
Route::post('/chat-cards/{card}/place', PlaceChatCardController::class)->name('chats.cards.place');

Route::middleware(GuardChat::class)->group(static function (): void {
    Route::get('/chats/{inbox}/messages/{message}', OpenChatMessageController::class)->name('chats.messages.show');
    Route::post('/chats/{inbox}/open', OpenChatController::class)->name('chats.open');
    Route::post('/chats/{inbox}/read', ReadChatMessagesController::class)->name('chats.read');
    Route::post('/chats/{inbox}/move', MoveChatTabController::class)->name('chats.move');
    Route::post('/chats/{inbox}/close', CloseChatController::class)->name('chats.close');
    Route::post('/chats/{inbox}/close-tabs/{side}', CloseChatTabsController::class)
        ->whereIn('side', array_column(ChatTabSide::cases(), 'value'))
        ->name('chats.closeTabs');
    Route::get('/chats/{inbox}/uploads/{upload}', DownloadChatUploadController::class)->name('chats.uploads.show');
});

Route::middleware(GuardChat::class.':'.GuardChat::UPDATE)->group(static function (): void {
    Route::post('/chats/{inbox}/settings', UpdateChatSettingsController::class)->name('chats.settings.update');
});

Route::middleware(GuardChat::class.':'.GuardChat::WRITE)->group(static function (): void {
    Route::post('/chats/{inbox}/messages', WriteChatMessageController::class)->name('chats.messages.store');
    Route::post('/chats/{inbox}/lost-messages', ReportLostMessageController::class)->name('chats.lost-messages.store');
    Route::post('/chats/{inbox}/agent', UpdateChatAgentController::class)->name('chats.agent.update');
    Route::post('/chats/{inbox}/messages/{message}/reactions', [ChatReactionController::class, 'add'])
        ->name('chats.messages.addReaction');
    Route::delete('/chats/{inbox}/messages/{message}/reactions', [ChatReactionController::class, 'remove'])
        ->name('chats.messages.removeReaction');
});
