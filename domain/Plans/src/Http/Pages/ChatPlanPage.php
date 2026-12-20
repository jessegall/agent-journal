<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a plan docked in it read in the panel beside it.
 */
#[TypeScript]
#[SharedTab(ChatPlansPage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[ChildAddress('plans/{record}', 'chats.plans.show')]
final class ChatPlanPage extends ChatRecordPanelPageLayout {}
