<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Exceptions\LinkRefused;
use App\Engine\Search\Contracts\SearchableRecord;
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
        return $this->mayChange($source) && $this->mayRead($target);
    }

    /**
     * Whether the record is there and its policy lets whoever acts change it.
     */
    private function mayChange(RecordReference $reference): bool
    {
        return $this->types->findRecord($reference)
            ->filter($this->isAllowed(Authorize::Update, ?))
            ->isDefined();
    }

    /**
     * Whether whoever acts is shown the record and may read it.
     */
    private function mayRead(RecordReference $reference): bool
    {
        return $this->types->findShownRecord($reference)
            ->filter($this->isReadable(...))
            ->isDefined();
    }

    /**
     * Whether the policy of the record lets whoever acts read it; one without a policy, such as a task, is read by
     * everyone who finds it in search.
     */
    private function isReadable(RootModel $record): bool
    {
        if (is_object($this->gate->getPolicyFor($record))) {
            return $this->isAllowed(Authorize::Read, $record);
        }

        return $record instanceof SearchableRecord;
    }

    /**
     * Whether the policy of the record lets whoever acts do this with it.
     */
    private function isAllowed(Authorize $ability, RootModel $record): bool
    {
        return $this->gate->forUser($this->current->actor())->allows($ability, $record);
    }
}
