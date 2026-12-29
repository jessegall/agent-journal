<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

/**
 * One part a screen does not show, with the names its line holds.
 */
final readonly class LeftOutNote
{
    /**
     * @param  LeftOutReason  $reason
     * @param  list<string>  $names
     */
    public function __construct(public LeftOutReason $reason, public array $names = []) {}
}
