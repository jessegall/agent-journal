<?php

declare(strict_types=1);

namespace Domain\Profiles\Events;

/**
 * The agents of a profile may reach addresses they could not reach before.
 */
final readonly class ProfileAddressesOpened extends ProfileUpdated {}
