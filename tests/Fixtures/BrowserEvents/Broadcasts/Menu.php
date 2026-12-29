<?php

declare(strict_types=1);

namespace Tests\Fixtures\BrowserEvents\Broadcasts;

final readonly class Menu
{
    /**
     * @param  list<string>  $readAgainOn
     */
    public function __construct(public array $readAgainOn = []) {}
}
