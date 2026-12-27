<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * Raised when a change at a service was finished.
 */
final readonly class IntegrationChangeFinished extends IntegrationChangeUpdated {}
