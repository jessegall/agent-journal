<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Resources\ChatMarkResource;

/**
 * Reads what a chat mark of one action opens, from the content its action sealed with it.
 */
interface MarkDialog
{
    /**
     * The version of the sealed content this dialog reads.
     */
    public function version(): int;

    /**
     * What the mark opens: its content, or the summary alone when the content is malformed.
     *
     * @param  ChatMarkResource  $mark
     * @param  array<string, mixed>  $payload
     * @return MarkDialogData
     */
    public function read(ChatMarkResource $mark, array $payload): MarkDialogData;
}
