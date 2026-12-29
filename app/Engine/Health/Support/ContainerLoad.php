<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Data\JournalDto;
use App\Engine\Health\Enums\MemoryGroup;

/**
 * What one container of the journal takes of the machine now.
 */
final class ContainerLoad extends JournalDto
{
    /**
     * @param  string  $name  what the container does, or its service while the journal has no words for it
     * @param  string  $container
     * @param  bool  $holdsAgents  whether agents and their commands run in it
     * @param  float  $processorPercent  of one core
     * @param  int  $memoryBytes
     * @param  bool  $isOfJournal  whether it is one of the journal itself
     * @param  MemoryGroup  $group  what its memory belongs to
     */
    public function __construct(
        public readonly string $name,
        public readonly string $container,
        public readonly bool $holdsAgents,
        public readonly float $processorPercent,
        public readonly int $memoryBytes,
        public readonly bool $isOfJournal = true,
        public readonly MemoryGroup $group = MemoryGroup::Journal,
    ) {}

    /**
     * The bytes of memory the containers of the journal take together.
     *
     * @param  list<self>  $loads
     * @return float
     */
    public static function memoryOf(array $loads): float
    {
        return array_sum(array_column(self::ofJournal($loads), 'memoryBytes'));
    }

    /**
     * The percent of a machine with so many cores the containers of the journal take together.
     *
     * @param  list<self>  $loads
     * @param  int  $cores
     * @return float
     */
    public static function processorPercentOf(array $loads, int $cores): float
    {
        return array_sum(array_column(self::ofJournal($loads), 'processorPercent')) / $cores;
    }

    /**
     * Those of the journal itself.
     *
     * @param  list<self>  $loads
     * @return list<self>
     */
    private static function ofJournal(array $loads): array
    {
        return array_values(array_filter($loads, static fn (self $load): bool => $load->isOfJournal));
    }
}
