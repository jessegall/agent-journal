<?php

declare(strict_types=1);

namespace Tests\Fixtures\Web\Lists;

use App\Deprecated\Http\Contracts\ListAudience;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Support\IdList;

/** The users a test lets read each list, keyed by the list's event name. */
final readonly class ListReadersByEvent implements ListAudience
{
    /**
     * @param  array<string, list<string>>  $readersByEvent
     */
    public function __construct(private array $readersByEvent) {}

    public function admittedTo(ListSubject $subject, array|string ...$userIds): array
    {
        $readers = $this->readersByEvent[$subject->eventName()] ?? [];
        $flatIds = IdList::flatten($userIds);

        return array_values(array_intersect($flatIds, $readers));
    }
}
