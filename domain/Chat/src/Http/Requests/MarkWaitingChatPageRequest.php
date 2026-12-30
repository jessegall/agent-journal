<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * A request that says a page starts to wait.
 */
#[Scoped]
final class MarkWaitingChatPageRequest extends WaitingChatPageRequest {}
