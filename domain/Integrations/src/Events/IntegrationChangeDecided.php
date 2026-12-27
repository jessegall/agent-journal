<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * Raised when somebody decided on a change at a service.
 */
final readonly class IntegrationChangeDecided extends IntegrationChangeUpdated {}
