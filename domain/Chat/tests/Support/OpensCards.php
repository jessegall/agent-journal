<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\CardObject;
use Domain\Chat\Http\Layouts\ChatCard;
use Inertia\Testing\AssertableInertia;

/**
 * Opens a floating card over a chat, as the button in the bar of the chat does.
 */
trait OpensCards
{
    /**
     * What the card holds, as an array, read the way the open card reads it.
     *
     * @param  string  $chatId
     * @param  class-string<ChatCard>  $card
     * @param  string|null  $value  the one value to read; the whole card when left out
     * @param  array<string, string>  $input  what the reload sends along
     * @return array<string, mixed>
     */
    private function cardIn(string $chatId, string $card, string|null $value = null, array $input = []): array
    {
        $key = ChildPlace::of($card)->key;
        $content = [];

        $name = $value === null ? $card::contentName() : $card::valueName($value);

        // An arrow function would fill a copy of the content.
        $keepContent = static function (AssertableInertia $reload) use ($key, &$content): void {
            $content = $reload->toArray()['props'][CardObject::CONTENTS][$key];
        };

        $this->get(route('chats.show', ['inbox' => $chatId, ...$input]))->assertInertia(
            static fn (AssertableInertia $page): AssertableInertia => $page
                ->missing($name)
                ->reloadOnly($name, $keepContent),
        );

        return $content;
    }

    /**
     * What the button of the card shows.
     *
     * @param  string  $chatId
     * @param  class-string<ChatCard>  $card
     * @return array<string, mixed>
     */
    private function badgeIn(string $chatId, string $card): array
    {
        $page = $this->get(route('chats.show', $chatId))->viewData('page');

        return $page['props']['cardBadges'][ChildPlace::of($card)->key];
    }
}
