<?php

declare(strict_types=1);

namespace Domain\Demos\Commands\NoteDemoUse;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Demos\Models\Demo;
use Domain\Demos\Support\DemoFollowUp;
use Generator;

#[Handles(NoteDemoUseCommand::class)]
final readonly class NoteDemoUseHandler extends CommandHandler
{
    public function __construct(private DemoFollowUp $followUp) {}

    /**
     * Notes the use.
     */
    public function handle(NoteDemoUseCommand $command, Demo $demo): Generator
    {
        $before = $demo->asResource();

        $demo->use($command->data);

        yield from $this->followUp->of($before, $demo->asResource());

        return $demo;
    }
}
