<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use App\Engine\Actors\Contracts\Actor;
use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Models\ChatMark;

/**
 * Reads what a chat mark of one action opens, for one viewer, from the content its action sealed with it.
 */
interface MarkDialog
{
    /**
     * The version of the sealed content this dialog reads.
     */
    public function version(): int;

    /**
     * What the mark opens for the viewer: its content, or the summary alone when the content is malformed or the viewer
     * may not read it.
     *
     * @param  ChatMark  $mark
     * @param  Actor  $viewer
     * @param  array<string, mixed>  $payload
     * @return MarkDialogData
     */
    public function read(ChatMark $mark, Actor $viewer, array $payload): MarkDialogData;
}
