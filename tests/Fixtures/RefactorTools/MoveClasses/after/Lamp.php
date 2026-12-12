<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses\Lights;

use Tests\Fixtures\RefactorTools\MoveClasses\Bulb;
/**
 * A lamp that makes copies of itself and names its bulbs in its doc comments only.
 */
final class Lamp
{
    /**
     * @param  list<Bulb>  $bulbs
     */
    public function __construct(public array $bulbs = []) {}

    /**
     * A lamp like this one, without bulbs.
     */
    public function copy(): Lamp
    {
        return new Lamp();
    }
}
