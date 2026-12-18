<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Menus;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\PageActionData;
use App\Http\Menus\Contracts\MenuExtension;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\RecordMenu;
use Domain\Chat\ChatDomain;
use Domain\Questions\Http\Pages\QuestionsChatPage;
use Domain\Questions\Models\Question;
use Override;

/**
 * Adds Open chat to the menu of a question created in a chat: the chat with its questions beside it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class QuestionChatMenuExtension implements MenuExtension
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function menuKey(): string
    {
        return RecordMenu::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(MenuData $menu, MenuRequest $request): MenuData
    {
        $record = RecordReference::findInText($request->subject)->filter(self::isQuestion(...));

        foreach ($record->flatMap(self::questionOf(...))->flatMap(self::inboxIdOf(...)) as $inboxId) {
            $href = route(QuestionsChatPage::route(), $inboxId);
            $action = PageActionData::visit(__('questions.chat_menu_extension.open_chat'), $href);

            return $menu->withGroup(MenuGroupData::ofActions('questions.chat', [$action]));
        }

        return $menu;
    }

    /**
     * Whether the record is a question.
     */
    private static function isQuestion(RecordReference $record): bool
    {
        return $record->isOf(Question::class);
    }

    /**
     * The question the record names.
     *
     * @param  RecordReference  $record
     * @return Option<Question>
     */
    private static function questionOf(RecordReference $record): Option
    {
        return Question::query()->whereKey($record->id)->option();
    }

    /**
     * The id of the chat the question was created in; none for a question created outside a chat.
     *
     * @param  Question  $question
     * @return Option<string>
     */
    private static function inboxIdOf(Question $question): Option
    {
        return $question->inbox_id;
    }
}
