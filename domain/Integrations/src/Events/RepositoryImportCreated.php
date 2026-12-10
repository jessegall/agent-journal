<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A repository import was created.
 */
final readonly class RepositoryImportCreated implements RepositoryImportEvent
{
    public function __construct(public string $importId, public int $number, public string $accountId) {}
}
