<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

/**
 * What a box of the test domain held went to other boxes.
 */
final readonly class BoxEmptied implements BoxMoveEvent
{
    /**
     * @param  string  $fromBoxId
     * @param  list<string>  $toBoxIds
     */
    public function __construct(public string $fromBoxId, public array $toBoxIds) {}
}
