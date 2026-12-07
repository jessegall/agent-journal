<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Tasks\States\Commands\RecordTaskCancelled;

use App\Bus\Attributes\HandledBy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Tests\Fixtures\Domains\Tasks\States\Commands\Support\TaskWatchRecord;
use Tests\Fixtures\Domains\Tasks\States\Policies\TaskWatchPolicy;

#[Authorize(TaskWatchPolicy::class, AccessType::Edit)]
#[HandledBy(RecordTaskCancelledHandler::class)]
final readonly class RecordTaskCancelledCommand extends TaskWatchRecord {}
