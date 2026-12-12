<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HandlerSteps;

use App\Engine\Bus\CommandHandler;
use Generator;

final readonly class UnformattedHandler extends CommandHandler
{
    public function handle(object $input): Generator
    {
        $source = $input->source;
        $actor = $input->actor(); // Keep the command's actor.

        $record = $this->record->resolve();
        $target = $this->target->resolve();

        $record->check($actor);
        $target->check(
            $source,
            $actor,
        );

        $data = [$source, $actor];
        $name = $record->name();

        if ($target->isReady()) {
            $key = $input->key;

            $target->close($key);
        }

        yield $data;
        yield $name;

        $log = $target->log();

        return $log;
    }

    private function unchanged(object $input): void
    {
        $name = $input->name;
        $this->remember($name);
    }
}
