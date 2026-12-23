<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Placeholders;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorDriverReader;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Options\Option;
use App\Engine\Projects\WorkingFolderReader;
use Override;

/**
 * What an agent that works in a container finds there and which folder stays; none for one on the user's machine.
 */
#[PlaceholderKey('agent.container')]
final readonly class ContainerPlaceholder implements InstructionPlaceholder
{
    public function __construct(private ActorDriverReader $drivers) {}

    #[Override]
    public function description(): string
    {
        return __('core.instructions.placeholders.container');
    }

    #[Override]
    public function valueFor(Actor $actor): Option
    {
        $values = ['folder' => WorkingFolderReader::SCRATCH_FOLDER];

        return $this->drivers->containerProviderOf($actor)->map(
            static fn (): string => __('core.instructions.container', $values),
        );
    }
}
