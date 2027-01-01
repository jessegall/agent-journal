<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a person approved when they asked to show a newer page under the same link.
 */
final class SharedLinkUpdate extends JournalDto
{
    /**
     * @param  string  $copyId  the reviewed page
     * @param  string  $manifestHash  what was reviewed of it
     * @param  int  $generation  the generation the page showed
     * @param  string  $operationId  names this press, so a lost answer is given again
     */
    public function __construct(
        public readonly string $copyId,
        public readonly string $manifestHash,
        public readonly int $generation,
        public readonly string $operationId,
    ) {}

    /**
     * What differs between this press and another with the same operation id, its presser among it.
     *
     * @param  string  $actorId
     * @return string
     */
    public function inputs(string $actorId): string
    {
        return hash('sha256', json_encode(
            ['update', $actorId, $this->copyId, $this->manifestHash, $this->generation],
            JSON_THROW_ON_ERROR,
        ));
    }
}
