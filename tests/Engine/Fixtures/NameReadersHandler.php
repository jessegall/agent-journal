<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;

#[Handles(NameReadersCommand::class)]
final readonly class NameReadersHandler extends CommandHandler
{
    /**
     * @param  list<Actor>  $readers
     * @return list<string>
     */
    public function handle(array $readers): array
    {
        return array_map(static fn (Actor $reader) => $reader->actorId(), $readers);
    }
}
