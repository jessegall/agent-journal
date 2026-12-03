<?php

declare(strict_types=1);

namespace Domain\Documents\Events;

use App\Actors\ActorReference;
use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A report was filed. It carries ids and the number, never the text.
 */
final readonly class ReportFiled implements ClientUpdate, DocumentEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $reportId,
        public int $number,
        public ActorReference $actor,
    ) {}
}
