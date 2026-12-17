<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use Domain\Integrations\Enums\ManifestProblem;
use RuntimeException;

/**
 * A service file refused, with the field it was refused at and why.
 */
final class ManifestRefused extends RuntimeException
{
    public function __construct(
        public readonly string $field,
        public readonly ManifestProblem $problem,
    ) {
        parent::__construct("{$field}: {$problem->value}");
    }

    /**
     * Refuses the file at the field for the problem.
     */
    public static function at(string $field, ManifestProblem $problem): self
    {
        return new self($field, $problem);
    }
}
