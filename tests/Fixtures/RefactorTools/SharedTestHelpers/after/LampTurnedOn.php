<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\SharedTestHelpers;

use Tests\Fixtures\RefactorTools\SharedTestHelpers\Support\SeedsLamps;
/**
 * A test with a copy of both methods of the trait, one with its name in a constant.
 */
final class LampTurnedOn
{
    use SeedsLamps;

    private const string ROOM = 'Kitchen';

    public function test_a_lamp_turns_on(): string
    {
        return self::ROOM.$this->lamp()->name;
    }
}
