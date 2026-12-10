<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use PhpOption\Option;

/**
 * An integration account was deleted; it carries the reference of the sealed token it held, so the token is erased.
 */
final readonly class IntegrationAccountDeleted implements IntegrationAccountEvent
{
    /**
     * @param  Option<string>  $secretReference
     */
    public function __construct(
        public string $accountId,
        public int $number,
        public string $actorId,
        public Option $secretReference,
    ) {}
}
