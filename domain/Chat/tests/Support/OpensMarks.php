<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Data\MarkDialogData;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\ToolMarkReader;

/**
 * Opens a mark the way its dialog does.
 */
trait OpensMarks
{
    /**
     * What the mark opens.
     */
    protected function dialogOf(ChatMark $mark): MarkDialogData
    {
        return $this->app->make(ToolMarkReader::class)->read($mark->asResource(), $mark->sealedContent());
    }
}
