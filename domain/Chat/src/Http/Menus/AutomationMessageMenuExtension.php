<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Menus\Attributes\ExtendsMenu;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\MenuRequest;
use Domain\Automation\AutomationDomain;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Http\Menus\Actions\AutomateMessageMenuActionData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Support\Str;
use Override;

/**
 * Offers a word-triggered automation from the visible text of a message in a writable chat.
 */
#[ExtendsMenu(MessageMenu::KEY)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class AutomationMessageMenuExtension implements MenuExtension
{
    private const int PHRASE_LENGTH = 80;

    public function __construct(private InboxesApi $inboxes, private ChatPolicy $policy) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $words = $this->inboxes->findMessageById($request->subject)
            ->filter(fn (MessageContract $message): bool => $this->policy->write($message->inboxId))
            ->flatMap(self::wordsOf(...));

        foreach ($words as $phrase) {
            $action = AutomateMessageMenuActionData::from(['phrase' => $phrase]);
            $item = MenuItemData::action('automate-message', __('chat.message_menu.automate'), $action, Icon::Effort);

            return $menu->withGroup(MenuGroupData::items('automation', [$item]));
        }

        return $menu;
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
        $phrase = Str::limit($text, self::PHRASE_LENGTH, '', preserveWords: true);

        $hasWords = preg_match('/[\p{L}\p{N}]/u', $phrase) === 1;

        return Option::when($hasWords, static fn (): string => $phrase);
    }
}
