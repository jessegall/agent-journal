<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\MoveClasses\Harbour;

/**
 * A ship that sails with the captain beside it.
 */
final class Ship
{
    /**
     * @param  list<Captain>  $formerCaptains
     */
    public function __construct(public Captain $captain, public array $formerCaptains = []) {}
}
