<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * The user of an account was asked for a repository.
 */
final readonly class RepositoryRequested extends RepositoryRequestUpdated {}
