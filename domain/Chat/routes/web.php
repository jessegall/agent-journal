<?php

declare(strict_types=1);

use Domain\Chat\Http\Controllers\AddChatFavoriteController;
use Domain\Chat\Http\Controllers\ArchiveChatController;
use Domain\Chat\Http\Controllers\ChatReactionController;
use Domain\Chat\Http\Controllers\CloseChatTabController;
use Domain\Chat\Http\Controllers\CreateChatController;
use Domain\Chat\Http\Controllers\DeleteChatController;
use Domain\Chat\Http\Controllers\DeleteChatUploadController;
use Domain\Chat\Http\Controllers\DownloadChatUploadController;
use Domain\Chat\Http\Controllers\KeepOnlyChatTabController;
use Domain\Chat\Http\Controllers\MoveChatTabController;
use Domain\Chat\Http\Controllers\OpenChatController;
use Domain\Chat\Http\Controllers\OpenLastChatController;
use Domain\Chat\Http\Controllers\OwnMessageController;
use Domain\Chat\Http\Controllers\PinChatTabController;
use Domain\Chat\Http\Controllers\PlaceChatCardController;
use Domain\Chat\Http\Controllers\ReadChatMessagesController;
use Domain\Chat\Http\Controllers\RemoveChatFavoriteController;
use Domain\Chat\Http\Controllers\RenameChatController;
use Domain\Chat\Http\Controllers\ReportLostMessageController;
use Domain\Chat\Http\Controllers\ShareChatUploadController;
use Domain\Chat\Http\Controllers\ShowFileContentController;
use Domain\Chat\Http\Controllers\UnarchiveChatController;
use Domain\Chat\Http\Controllers\UnpinChatTabController;
use Domain\Chat\Http\Controllers\UpdateChatAgentController;
use Domain\Chat\Http\Controllers\UpdateChatSettingsController;
use Domain\Chat\Http\Controllers\WriteChatMessageController;
use Domain\Chat\Http\Middleware\GuardChat;
use Illuminate\Support\Facades\Route;

Route::get('/files/{upload}/content', ShowFileContentController::class)->name('files.content');
Route::get('/last-chat', OpenLastChatController::class)->name('chats.last');
Route::post('/chats', CreateChatController::class)->name('chats.store');
Route::post('/chat-cards/{card}/place', PlaceChatCardController::class)->name('chats.cards.place');
Route::middleware(GuardChat::class)->group(static function (): void {
    Route::post('/chats/{inbox}/open', OpenChatController::class)->name('chats.open');
    Route::post('/chats/{inbox}/read', ReadChatMessagesController::class)->name('chats.read');
    Route::post('/chats/{inbox}/move', MoveChatTabController::class)->name('chats.move');
    Route::post('/chats/{inbox}/close', CloseChatTabController::class)->name('chats.close');
    Route::post('/chats/{inbox}/close-others', KeepOnlyChatTabController::class)->name('chats.closeOthers');
    Route::post('/chats/{inbox}/pin', PinChatTabController::class)->name('chats.pin');
    Route::post('/chats/{inbox}/unpin', UnpinChatTabController::class)->name('chats.unpin');
    Route::post('/chats/{inbox}/favorite', AddChatFavoriteController::class)->name('chats.favorite');
    Route::post('/chats/{inbox}/unfavorite', RemoveChatFavoriteController::class)->name('chats.unfavorite');
    Route::get('/chats/{inbox}/uploads/{upload}', DownloadChatUploadController::class)->name('chats.uploads.show');
});

Route::middleware(GuardChat::class.':'.GuardChat::UPDATE)->group(static function (): void {
    Route::post('/chats/{inbox}/rename', RenameChatController::class)->name('chats.rename');
    Route::post('/chats/{inbox}/settings', UpdateChatSettingsController::class)->name('chats.settings.update');
    Route::post('/chats/{inbox}/delete', DeleteChatController::class)->name('chats.delete');
});

Route::middleware(GuardChat::class.':'.GuardChat::WRITE)->group(static function (): void {
    Route::post('/chats/{inbox}/messages', WriteChatMessageController::class)->name('chats.messages.store');
    Route::post('/chats/{inbox}/lost-messages', ReportLostMessageController::class)->name('chats.lost-messages.store');
    Route::patch(
        '/chats/{inbox}/messages/{message}',
        [OwnMessageController::class, 'update'],
    )->name('chats.messages.update');
    Route::post('/chats/{inbox}/messages/{message}/delete', [OwnMessageController::class, 'delete'])
        ->name('chats.messages.delete');
    Route::post('/chats/{inbox}/agent', UpdateChatAgentController::class)->name('chats.agent.update');
    Route::post('/chats/{inbox}/archive', ArchiveChatController::class)->name('chats.archive');
    Route::post('/chats/{inbox}/unarchive', UnarchiveChatController::class)->name('chats.unarchive');
    Route::post('/chats/{inbox}/messages/{message}/reactions', [ChatReactionController::class, 'add'])
        ->name('chats.messages.addReaction');
    Route::delete('/chats/{inbox}/messages/{message}/reactions', [ChatReactionController::class, 'remove'])
        ->name('chats.messages.removeReaction');
    Route::post('/chats/{inbox}/uploads/{upload}/share', ShareChatUploadController::class)->name('chats.uploads.share');
    Route::post(
        '/chats/{inbox}/uploads/{upload}/delete',
        DeleteChatUploadController::class,
    )->name('chats.uploads.delete');
});
