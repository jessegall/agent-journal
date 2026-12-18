<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses\Sea;

/**
 * A ship that sails with the captain beside it.
 */
final class Ship
{
    /**
     * @param  list<Skipper>  $formerCaptains
     */
    public function __construct(public Skipper $captain, public array $formerCaptains = []) {}
}
