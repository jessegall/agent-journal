<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Options\Option;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\VisibleMachines;
use Override;

/**
 * Which machines still use the old paths.
 *
 * @implements PageResolver<Option<string>>
 */
final readonly class OldPathsResolver implements PageResolver
{
    public function __construct(
        private VisibleMachines $machines,
    ) {}

    /**
     * Their names; none when no machine hosts agents.
     */
    #[Override]
    public function resolve(): Option
    {
        $names = $this->machines->read()
            ->filter(static fn (Machine $machine): bool => $machine->key_digest->isDefined())
            ->map(static fn (Machine $machine): string => $machine->name->getOrElse(''))
            ->values();

        return Option::when($names->isNotEmpty(), static fn (): string => __('machines.old_paths', [
            'machines' => $names->implode(', '),
        ]));
    }
}
