<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A project did not get this GitHub account.
 */
final readonly class ProjectGithubAccountRefused implements IntegrationAccountEvent
{
    public function __construct(public string $accountId, public int $number, public string $actorId) {}
}
