<?php

declare(strict_types=1);

namespace App\Engine\Health\Support;

use App\Engine\Data\JournalDto;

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
     */
    public function __construct(
        public readonly string $name,
        public readonly string $container,
        public readonly bool $holdsAgents,
        public readonly float $processorPercent,
        public readonly int $memoryBytes,
    ) {}

    /**
     * The bytes of memory the containers take together.
     *
     * @param  list<self>  $loads
     * @return float
     */
    public static function memoryOf(array $loads): float
    {
        return array_sum(array_column($loads, 'memoryBytes'));
    }

    /**
     * The percent of a machine with so many cores the containers take together.
     *
     * @param  list<self>  $loads
     * @param  int  $cores
     * @return float
     */
    public static function processorPercentOf(array $loads, int $cores): float
    {
        return array_sum(array_column($loads, 'processorPercent')) / $cores;
    }
}
