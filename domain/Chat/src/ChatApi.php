<?php

declare(strict_types=1);

namespace Domain\Chat;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The one way into the Chat domain from outside it, which offers nothing yet.
 */
final readonly class ChatApi implements DomainApi {}
