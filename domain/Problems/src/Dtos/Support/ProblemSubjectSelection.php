<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

use Domain\Problems\Data\ProblemSubject;

/**
 * The subject of the problem a caller asks about.
 */
final readonly class ProblemSubjectSelection
{
    public function __construct(public ProblemSubject $subject) {}
}
