<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The user of an account answered a request for a repository.
 */
final readonly class RepositoryRequestAnswered extends RepositoryRequestUpdated {}
