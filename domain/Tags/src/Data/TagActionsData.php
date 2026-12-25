<?php

declare(strict_types=1);

namespace Domain\Tags\Data;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Tags\Commands\DeleteTag\DeleteTagCommand;
use Domain\Tags\Http\Dialogs\JoinTagDialog;
use Domain\Tags\Http\Dialogs\RenameTagDialog;
use Domain\Tags\Models\Tag;
use Domain\Tags\Support\TagUseReader;
use Illuminate\Container\Container;

/**
 * A tag's actions in its list item's menu and on its reader, built from the model.
 */
final class TagActionsData extends RecordActionsData
{
    /**
     * Renaming the tag, joining it with another and deleting it.
     */
    public static function fromTag(Tag $tag): RecordActionsData
    {
        $rename = PageActionData::dialog(
            __('tags.actions.rename'),
            DialogReferenceData::forRecord(RenameTagDialog::class, $tag->id),
        );

        $join = PageActionData::dialog(
            __('tags.actions.join'),
            DialogReferenceData::forRecord(JoinTagDialog::class, $tag->id),
        );

        return self::of([$rename->withIcon(Icon::Edit), $join->withIcon(Icon::Link)])
            ->withDeleteAction(self::deletionOf($tag));
    }

    /**
     * Deleting the tag, which says how many records lose it.
     */
    private static function deletionOf(Tag $tag): PageActionData
    {
        $question = __('tags.actions.delete_question', ['name' => $tag->name]);
        $line = trans_choice('tags.actions.delete_line', self::countOf($tag));
        $notice = __('tags.actions.deleted', ['name' => $tag->name]);

        return PageActionData::deleteThrough(DeleteTagCommand::class, $tag->id, $question, $notice)
            ->named(__('core.frontend.words.delete'))
            ->withIcon(Icon::Delete)
            ->withConfirmLine($line)
            ->withConfirmLabel(__('core.frontend.words.delete'));
    }

    /**
     * How many records the viewer finds with the tag: as its list counted them, or read for the tag alone.
     */
    private static function countOf(Tag $tag): int
    {
        if ($tag->tagged_records_count !== null) {
            return $tag->tagged_records_count;
        }

        $container = Container::getInstance();
        $viewer = $container->make(CurrentActor::class)->actor();

        return $container->make(TagUseReader::class)->totalOf($tag->id, $viewer);
    }
}
