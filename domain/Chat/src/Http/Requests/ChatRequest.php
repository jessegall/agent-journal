<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Requests;

use App\Http\Requests\RecordRequest;

/**
 * The request of a page about one chat, the chat of the inbox the address names.
 */
final class ChatRequest extends RecordRequest
{
    protected const string PARAMETER = 'inbox';
}
