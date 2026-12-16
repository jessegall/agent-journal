<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Enums\Icon;
use Domain\Chat\ChatDomain;
use Domain\Chat\Http\Layouts\ChatRecordsPanelPageLayout;
use Domain\Plans\Models\Plan;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with the plans docked in it listed in the panel beside it.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatPlansPage extends ChatRecordsPanelPageLayout
{
    #[Override]
    public static function key(): string
    {
        return 'plans';
    }

    #[Override]
    public static function label(): string
    {
        return __('plans.chat_panel.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Flag;
    }

    #[Override]
    public static function route(): string
    {
        return 'chats.plans';
    }

    #[Override]
    public static function position(): int
    {
        return 70;
    }

    #[Override]
    public static function emptyNoticeTitle(): string
    {
        return __('plans.chat_panel.empty_notice.title');
    }

    #[Override]
    public static function emptyNoticeText(): string
    {
        return __('plans.chat_panel.empty_notice.text');
    }

    #[Override]
    public static function recordClass(): string
    {
        return Plan::class;
    }

    #[Override]
    public static function recordPage(): string
    {
        return ChatPlanPage::class;
    }
}
