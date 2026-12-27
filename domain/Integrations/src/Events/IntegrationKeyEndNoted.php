<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The user of an account was notified of the day its key ends.
 */
final readonly class IntegrationKeyEndNoted extends IntegrationAccountUpdated {}
