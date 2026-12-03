<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExportedEvents\Support;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;

/**
 * An event a fixture domain exports from outside any Events folder: the exports list, not the folder, makes it public.
 */
final readonly class ReportPrepared implements Event
{
    use DefersUntilCommit;

    public function __construct(public string $reportId) {}
}
