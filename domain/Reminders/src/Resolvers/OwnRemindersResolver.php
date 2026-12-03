<?php

declare(strict_types=1);

namespace Domain\Reminders\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Reminders\Data\ReminderList;
use Domain\Reminders\Http\Requests\RemindersRequest;
use Domain\Reminders\Repositories\Support\ReminderReader;

/**
 * The page of the calling actor's own reminders the request asks for.
 *
 * @extends Resolver<ReminderList>
 */
final class OwnRemindersResolver extends Resolver
{
    public function __construct(private readonly ReminderReader $reader, private readonly RemindersRequest $request) {}

    public function resolve(): ReminderList
    {
        return $this->reader->own($this->request->pageNumber());
    }
}
