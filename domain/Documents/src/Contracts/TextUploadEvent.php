<?php

declare(strict_types=1);

namespace Domain\Documents\Contracts;

use App\States\Contracts\Events\Event;
use Domain\Documents\DocumentEntity;

/**
 * A change to a text upload: every event of it implements this, so a listener typed on it receives them all.
 */
interface TextUploadEvent extends DocumentEntity, Event
{
    public string $uploadId { get; }
}
