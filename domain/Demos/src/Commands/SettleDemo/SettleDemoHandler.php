<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\SettleDemo;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(SettleDemoCommand::class)]
final readonly class SettleDemoHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Settles it.
     */
    public function handle(SettleDemoCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->settle();

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}
