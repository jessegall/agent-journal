<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * One finding as a checker reports it: the rule, the file and line, and what the checker says or shows of it.
 */
final readonly class ReportedFinding
{
    public function __construct(
        public string $rule,
        public string $path,
        public int $line,
        public string $text = '',
    ) {}
}
