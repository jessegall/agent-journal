<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Menus\Contracts\Contextual;
use App\Http\Menus\Data\MenuReferenceData;
use Domain\Chat\Http\Menus\ChatMenu;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat that stands open over every page, as its title bar shows it and its tab once it is minimised: its name, its agent,
 * how many of its messages the viewer has not read and how the newest of those starts.
 */
#[TypeScript]
final class OpenChatData extends JournalData implements Contextual
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  int  $count  the messages the viewer has not read
     * @param  Option<string>  $newWords  how the newest of those starts; none while every message is read
     * @param  Option<ChatAgentMarkData>  $agent  none for a chat without one
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  bool|Optional  $isNaming  whether another name is being made for the chat
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly int $count,
        public readonly Option $newWords,
        public readonly Option $agent,
        public readonly Option $contextMenu,
        public readonly bool|Optional $isNaming = new Optional(),
    ) {}

    /**
     * The chat of an inbox that was read with how much the viewer has not read.
     *
     * @param  InboxContract  $inbox
     * @param  Option<string>  $newWords
     * @param  Option<ChatAgentMarkData>  $agent
     * @return self
     */
    public static function ofInbox(InboxContract $inbox, Option $newWords, Option $agent): self
    {
        $contextMenu = Option::fromValue(MenuReferenceData::to(ChatMenu::class, $inbox->id));

        return new self(
            $inbox->id,
            $inbox->label,
            $inbox->unreadCount(),
            $newWords,
            $agent,
            $contextMenu,
            $inbox->isNaming(),
        );
    }
}
