<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\RefusableCommandSource;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\States\Contracts\CommandRequestReceiver;

/**
 * The commands that a state of any running domain can refuse.
 */
final class RefusableCommandRegistry
{
    /**
     * What each running domain says of its states, read once.
     *
     * @var list<RefusableCommandSource>
     */
    private array $sources;

    public function __construct(private readonly Journal $journal) {}

    /**
     * The states that can refuse this call of the command; none for a command nothing can refuse.
     *
     * @param  Command  $command
     * @return list<class-string<CommandRequestReceiver>>
     */
    public function refusingStatesOf(Command $command): array
    {
        $this->sources ??= $this->journal->extensions()->implementing(RefusableCommandSource::class)->make();

        $refusing = array_filter(
            $this->sources,
            static fn (RefusableCommandSource $source): bool => $source->isRefusable($command),
        );

        return array_values(array_map(
            static fn (RefusableCommandSource $source): string => $source->refusingState(),
            $refusing,
        ));
    }
}
