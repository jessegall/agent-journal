<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A question as an item of the Questions tab beside a chat, built from the model.
 */
final class QuestionPanelItemData extends PanelItemData
{
    /**
     * The statuses in the order their groups stand; a revoked question stands among the answered ones.
     */
    private const array GROUP_ORDER = [QuestionStatus::Open, QuestionStatus::Answered];

    /**
     * The most characters of why it was put an item holds, which fill the widest panel.
     */
    private const int CONTEXT_LIMIT = 140;

    /**
     * The question in the group of its status, with its number, and why it was put below its title while it is open.
     */
    public static function fromQuestion(Question $question): PanelItemData
    {
        $item = self::atRoute($question->id, $question->title, Icon::Speech, 'questions.show')
            ->withIconStatus($question->status->iconStatus(), $question->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($question)))
            ->inGroup(self::groupOf($question->status))
            ->withNumber($question->number);

        if ($question->status->is(QuestionStatus::Revoked)) {
            return $item->withNote($question->status->label());
        }

        if ($question->status->isEnded()) {
            return $item;
        }

        $context = Str::limit(Str::squish($question->context), self::CONTEXT_LIMIT);

        $askedAt = $question->created_at ?? Carbon::now();

        return $item->withLine("{$askedAt->ago()} · {$context}")->sayingAgeOf($askedAt);
    }

    /**
     * The group a question of the status stands in.
     */
    public static function groupOf(QuestionStatus $status): ListItemGroupData
    {
        $group = $status->isEnded() ? QuestionStatus::Answered : $status;

        return ListItemGroupData::ofStatus($group, $group->label(), self::GROUP_ORDER, $status->isEnded());
    }
}
