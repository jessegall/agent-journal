<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Menus;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Automation\Commands\CreateAutomationDraft\CreateAutomationDraftCommand;
use Domain\Automation\Data\SaidTriggerData;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Http\Menus\Actions\AutomateMessageMenuActionData;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Chat\ChatDomain;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Str;
use Override;

/**
 * Offers a word-triggered automation from the visible text of a message in a writable chat.
 */
#[ExtendsMenu(MessageMenu::KEY)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AutomationMessageMenuExtension implements MenuExtension
{
    public function __construct(
        private InboxesApi $inboxes,
        private PlaceAccessRegistry $access,
        private CurrentActor $current,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $written = $this->inboxes->findMessageById($request->subject)->filter($this->mayWriteBeside(...));

        foreach ($written as $message) {
            foreach (self::wordsOf($message) as $phrase) {
                $action = $this->actionOf($message, $phrase);
                $label = __('automation.chat.automate');
                $item = MenuItemData::action('automate-message', $label, $action, Icon::Effort);

                return $menu->withGroup(MenuGroupData::items('automation', [$item]));
            }
        }

        return $menu;
    }

    /**
     * Whether the viewer may write in the chat of the message.
     */
    private function mayWriteBeside(MessageContract $message): bool
    {
        $chat = RecordReference::to(Inbox::class, $message->inboxId);

        return $this->access->mayWrite($this->current->actor(), $chat);
    }

    /**
     * Opens a new automation that waits for the phrase from who wrote the message, while they are in the chat.
     */
    private function actionOf(MessageContract $message, string $phrase): AutomateMessageMenuActionData
    {
        $isMember = $this->inboxes->exists(
            InboxFilters::all()->only($message->inboxId)->withAnyOf([$message->actorId]),
        );

        $speaker = $isMember ? ['actorId' => $message->actorId] : [];
        $chat = RecordReference::to(Inbox::class, $message->inboxId)->toText();

        $createHref = ReaderActionAddress::withoutRecord(CreateAutomationDraftCommand::class);

        return AutomateMessageMenuActionData::from([
            'fields' => ['trigger' => [
                'type' => TriggerType::Said,
                'phrase' => $phrase,
                ...$speaker,
            ]],
            'place' => $chat,
            'createHref' => $createHref,
        ]);
    }

    /**
     * The opening words of the author's text when they can be used as a phrase.
     *
     * @param  MessageContract  $message
     * @return Option<string>
     */
    private static function wordsOf(MessageContract $message): Option
    {
        if (preg_match('/\[\[\w+:|<\/?[a-z]|^`{3}|^~{3}/mi', $message->body) === 1) {
            return new None();
        }

        $body = Str::replaceMatches('/^\h*>.*$/mu', '', $message->body);
        $text = ChatReplyData::startOf($body, 300);
        $phrase = Str::limit($text, SaidTriggerData::PHRASE_LIMIT, '', preserveWords: true);

        $hasWords = preg_match('/[\p{L}\p{N}]/u', $phrase) === 1;

        return Option::when($hasWords, static fn (): string => $phrase);
    }
}
