<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * An account whose sign-in the service turned down can be used again, as it was renewed.
 */
final readonly class IntegrationSignInRestored extends IntegrationAccountUpdated {}
