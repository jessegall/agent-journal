<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos\Support;

/**
 * The retained draft a caller asks for, by its id.
 */
final readonly class DraftSelection
{
    public function __construct(public string $draftId) {}
}
