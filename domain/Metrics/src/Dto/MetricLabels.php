<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Data\JournalDto;

/**
 * The labels of a point, sorted by their name, so the same labels are always written the same.
 */
final class MetricLabels extends JournalDto
{
    /**
     * The most labels a point holds.
     */
    public const int LIMIT = 8;

    /**
     * @param  array<string, int|string>  $values
     */
    public function __construct(
        #[KeyedByName('the name of a label a caller chose')]
        public readonly array $values = [],
    ) {}

    /**
     * The labels sorted by their names.
     *
     * @param  array<string, int|string>  $values
     * @return self
     */
    public static function sorted(array $values): self
    {
        ksort($values, SORT_STRING);

        return new self($values);
    }

    /**
     * The one way these labels are written, by which two places are compared.
     */
    public function key(): string
    {
        return (string) json_encode((object) $this->values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
