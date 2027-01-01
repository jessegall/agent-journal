<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\ListsRecords;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Plans\Http\Requests\ChatPlansRequest;
use Domain\Plans\Models\Plan;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the plans docked in it listed in the panel beside it.
 */
#[TypeScript]
#[ListsRecords(Plan::class, 'plans.show')]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildScreen('plans', 'chats.plans', 'plans.chat_panel.label', Icon::Flag, 70)]
#[EmptyNotice('plans.chat_panel.empty_notice.title', new Some('plans.chat_panel.empty_notice.text'))]
#[PageRequest(ChatPlansRequest::class)]
final class ChatPlansPage extends ChatRecordsPanelPageLayout {}
