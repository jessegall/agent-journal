<?php

declare(strict_types=1);

namespace Domain\Plans\Dto;

use App\Engine\Data\JournalDto;

/**
 * A task to write into a phase of a plan.
 */
final class PlannedTask extends JournalDto
{
    public function __construct(
        public readonly string $title,
        public readonly string $brief,
    ) {}

    /**
     * The task of plain values.
     *
     * @param  array{title: string, brief: string}  $values
     * @return self
     */
    public static function ofValues(array $values): self
    {
        return new self(...$values);
    }
}
