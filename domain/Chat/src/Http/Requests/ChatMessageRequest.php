<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Domain\Chat\Http\Requests\Concerns\ChecksChatInput;
use Illuminate\Container\Attributes\Scoped;

/**
 * The chat opened at a message linked from elsewhere.
 */
#[Scoped]
final class ChatMessageRequest extends ChatRequest implements ChecksChatInput {}
