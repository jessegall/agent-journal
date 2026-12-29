<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Events;

/**
 * The workers of the server run the domains as they are switched now.
 */
final readonly class DomainsReloaded implements DomainSwitchEvent {}
