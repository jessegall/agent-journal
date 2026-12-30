<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A request that says a waiting page is gone.
 */
#[Scoped]
final class LeaveWaitingChatPageRequest extends WaitingChatPageRequest {}
