<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the card with the settings of a chat.
 */
#[Scoped]
final class ChatSettingsRequest extends ChatRequest {}
