<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\LinkRefused;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Auth\Access\Gate;
use Override;

/**
 * Makes the links between records for other domains.
 */
#[Scoped]
final readonly class LinkWriter implements Contracts\LinkWriter
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private RecordTypeRegistry $types,
        private Gate $gate,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function link(RecordReference $source, RecordReference $target): void
    {
        if (! $this->mayLink($source, $target)) {
            throw LinkRefused::notAllowed($source->toText(), $target->toText());
        }

        $this->commands->dispatch(new CreateLinkCommand($source->toText(), $target->toText(), keepsExisting: true));
    }

    /**
     * Whether whoever acts may change the source and read the target.
     */
    private function mayLink(RecordReference $source, RecordReference $target): bool
    {
        return $this->isAllowed(Authorize::Update, $source) && $this->isAllowed(Authorize::Read, $target);
    }

    /**
     * Whether the record is there and its policy lets whoever acts do this with it.
     */
    private function isAllowed(Authorize $ability, RecordReference $reference): bool
    {
        $gate = $this->gate->forUser($this->current->actor());

        return $this->types->findRecord($reference)
            ->filter($gate->allows($ability, ?))
            ->isDefined();
    }
}
