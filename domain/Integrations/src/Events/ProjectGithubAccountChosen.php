<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A project was given this GitHub account, which it fetches and pushes with from now on.
 */
final readonly class ProjectGithubAccountChosen implements IntegrationAccountEvent
{
    public function __construct(public string $accountId, public int $number, public string $actorId) {}
}
