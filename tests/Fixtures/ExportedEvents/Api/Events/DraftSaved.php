<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExportedEvents\Api\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * An event a fixture domain keeps in Api/Events without exporting it: the folder alone does not make it public.
 */
final readonly class DraftSaved implements Event
{
    use DefersUntilCommit;

    public function __construct(public string $draftId) {}
}
