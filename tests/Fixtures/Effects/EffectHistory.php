<?php

declare(strict_types=1);

namespace Tests\Fixtures\Effects;

final class EffectHistory
{
    /** @var list<string> */
    public array $events = [];

    public function __construct(public readonly string $name = 'resource') {}

    public function record(string $action, string $resource): void
    {
        $this->events[] = "{$action}:{$resource}";
    }
}
