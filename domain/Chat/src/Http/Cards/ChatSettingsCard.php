<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Cards;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Data\ChatSettingsData;
use Domain\Chat\Events\ChatSettingsEvent;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Chat\Http\Requests\ChatSettingsRequest;
use Domain\Chat\Http\Resolvers\ChatSettingsResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings of one chat, for everyone in it, each a switch.
 */
#[TypeScript]
#[PageRequest(ChatSettingsRequest::class)]
#[PanelComponent('components/panel/ChatSettingsPanel')]
#[EmptyNotice('chat.settings_card.empty.title', 'chat.settings_card.empty.text')]
#[ChildCard('settings', 'chats.settings', 'chat.settings_card.label', Icon::Settings, 90, staysOnPhone: false)]
final class ChatSettingsCard extends ChatCard
{
    /**
     * Each setting, read again when someone changes one.
     */
    #[DataResolver(ChatSettingsResolver::class, reloadSignals: [ChatSettingsEvent::class])]
    public LiveProp|ChatSettingsData $settings;
}
