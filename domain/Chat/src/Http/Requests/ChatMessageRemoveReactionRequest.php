<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

#[Scoped]
final class ChatMessageRemoveReactionRequest extends ChatReactionRequest {}
