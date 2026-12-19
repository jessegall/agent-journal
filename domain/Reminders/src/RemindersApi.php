<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Engine\Domains\Contracts\DomainApi;

/**
 * The reads and writes of the Reminders domain for other domains: none, as no other domain uses any.
 */
final readonly class RemindersApi implements DomainApi {}
