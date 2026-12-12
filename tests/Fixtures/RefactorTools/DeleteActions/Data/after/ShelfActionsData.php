<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\DeleteActions\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Tests\Fixtures\RefactorTools\DeleteActions\Commands\DeleteShelf\DeleteShelfCommand;
use Tests\Fixtures\RefactorTools\DeleteActions\Models\Shelf;

/**
 * A shelf's actions, in its list item's menu, built from the model.
 */
final class ShelfActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this shelf?';

    private const string DELETED = 'Shelf deleted.';

    /**
     * Deleting the shelf, once it is confirmed.
     */
    public static function fromShelf(Shelf $shelf): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteShelfCommand::class,
            $shelf->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
