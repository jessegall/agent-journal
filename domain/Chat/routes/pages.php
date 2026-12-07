<?php

declare(strict_types=1);

use App\Http\Accounts\AccountOwnerCheck;
use App\Http\Navigation\DeclaredPageCatalogue;
use App\Projects\ConnectionsOwnerCheck;
use Domain\Chat\Http\Controllers\AgentChatsController;
use Domain\Chat\Http\Controllers\AgentSheetsController;
use Domain\Chat\Http\Controllers\AnswerQuestionController;
use Domain\Chat\Http\Controllers\ChangeAgentProjectsController;
use Domain\Chat\Http\Controllers\ChatController;
use Domain\Chat\Http\Controllers\Membership\AddParticipantController;
use Domain\Chat\Http\Controllers\Membership\CloseChatController;
use Domain\Chat\Http\Controllers\Membership\CreateGroupChatController;
use Domain\Chat\Http\Controllers\Membership\LeaveChatController;
use Domain\Chat\Http\Controllers\Membership\RemoveChatController;
use Domain\Chat\Http\Controllers\Membership\RemoveParticipantController;
use Domain\Chat\Http\Controllers\Membership\StartPairChatController;
use Domain\Chat\Http\Controllers\Membership\TransferChatController;
use Domain\Chat\Http\Controllers\ReactToMessageController;
use Domain\Chat\Http\Controllers\ReadShownController;
use Domain\Profiles\Http\Controllers\RemoveScriptEditorChatController;
use Domain\Chat\Http\Controllers\RenameChatController;
use Domain\Profiles\Http\Controllers\ReplaceScriptEditorChatController;
use Domain\Chat\Http\Controllers\SendMessageController;
use Domain\Chat\Http\Controllers\SetAgentDispatchController;
use Domain\Chat\Http\Controllers\StartAgentChatController;
use Domain\Profiles\Http\Controllers\StartScriptEditorChatController;
use Domain\Chat\Http\Controllers\UndockController;
use Domain\Chat\Http\Pages\Chat\ChatPage;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Chat'])->group(function (): void {
    Route::get('chats', [ChatController::class, 'index'])
        ->name('chat.index')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('chats/new', [ChatController::class, 'new'])
        ->name('chat.new-chat')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('chats/{chat}', [ChatController::class, 'chat'])
        ->name(ChatPage::ROUTE)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    // A chat with one of its agents' pages open beside it: each a child page of the chat at its own address.
    Route::get('chats/{chat}/agents/{agent}/terminal', [ChatController::class, 'terminal'])
        ->whereUlid('agent')
        ->name('chat.agent-terminal')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('chats/{chat}/agents/{agent}/activity', [ChatController::class, 'activity'])
        ->whereUlid('agent')
        ->name('chat.agent-activity')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::post('chat/messages', SendMessageController::class)
        ->name('chat.send');

    Route::post('chat/agents', StartAgentChatController::class)
        ->name('chat.start-agent');

    Route::post('chat/agents/{agent}/projects', ChangeAgentProjectsController::class)
        ->whereUlid('agent')
        ->name('chat.change-projects')
        ->middleware('journal.check:'.ConnectionsOwnerCheck::class);

    Route::post('chat/messages/read', ReadShownController::class)
        ->name('chat.read');

    Route::post('chat/messages/react', ReactToMessageController::class)
        ->name('chat.react');

    Route::post('chat/agents/dispatch', SetAgentDispatchController::class)
        ->name('chat.agent-dispatch');

    Route::post('chat/questions/answer', AnswerQuestionController::class)
        ->name('chat.reply-to-question');

    Route::post('chat/dock/remove', UndockController::class)
        ->name('chat.undock');

    Route::post('chat/chats', CreateGroupChatController::class)
        ->name('chat.create-group');

    Route::post('chat/chats/pair', StartPairChatController::class)
        ->name('chat.start-pair');

    Route::post('chat/chats/members', AddParticipantController::class)
        ->name('chat.add-member');

    Route::post('chat/chats/members/remove', RemoveParticipantController::class)
        ->name('chat.remove-member');

    Route::post('chat/chats/transfer', TransferChatController::class)
        ->name('chat.transfer');

    Route::post('chat/chats/leave', LeaveChatController::class)
        ->name('chat.leave');

    Route::post('chat/chats/close', CloseChatController::class)
        ->name('chat.close');

    Route::post('chat/chats/{chat}/rename', RenameChatController::class)
        ->whereUlid('chat')
        ->name('chat.rename');

    Route::post('chat/chats/remove', RemoveChatController::class)
        ->name('chat.remove');
});

Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Chat', 'journal.check:'.AccountOwnerCheck::class])
    ->prefix('scripts/{profile}/chat')
    ->name('chat.script-editor.')
    ->group(function (): void {
        Route::post('start', StartScriptEditorChatController::class)->name('start');

        Route::post('{placement}/replace', ReplaceScriptEditorChatController::class)
            ->whereUlid('placement')->name('replace');

        Route::post('{placement}/remove', RemoveScriptEditorChatController::class)
            ->whereUlid('placement')->name('remove');
    });

// An agent's Chats tab, a page of the agent's own that this domain adds.
Route::middleware(['web', 'auth', 'journal.user', 'journal.domain:Chat', 'journal.check:'.AccountOwnerCheck::class])
    ->group(function (): void {
        Route::get('/agents/{agent}/chats', AgentChatsController::class)
            ->whereUlid('agent')
            ->name('agents.chats')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

        // An agent's Recent activity and Terminal, each in a sheet beside the agent's page at its own address.
        Route::get('/agents/{agent}/activity', [AgentSheetsController::class, 'activity'])
            ->whereUlid('agent')
            ->name('agents.activity')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

        Route::get('/agents/{agent}/terminal', [AgentSheetsController::class, 'terminal'])
            ->whereUlid('agent')
            ->name('agents.terminal')
            ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    });
