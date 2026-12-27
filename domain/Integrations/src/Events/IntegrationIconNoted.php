<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The icon of an integration account's service was found, or is another one now.
 */
final readonly class IntegrationIconNoted extends IntegrationAccountUpdated {}
