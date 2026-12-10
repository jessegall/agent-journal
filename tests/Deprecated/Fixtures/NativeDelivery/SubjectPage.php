<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use Generator;

/** A page listener whose one scoped fact refreshes several fields under the events of what it changed. */
final readonly class SubjectPage
{
    /**
     * @param  list<string>  $userIds
     */
    public function handle(array $userIds): Generator
    {
        yield new LiveValueInvalidated(PageData::Projects->eventName(), $userIds);
        yield new LiveValueInvalidated(PageData::AgentsList->eventName(), $userIds);
    }
}
