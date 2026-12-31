<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageReader;
use Domain\Integrations\Contracts\AccountSkillSource;
use Domain\Integrations\Data\AccountSkillsData;
use Domain\Integrations\Events\IntegrationAccountEvent;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Override;

/**
 * The skills that are read before the account is used.
 *
 * @implements PageReader<Option<AccountSkillsData>>
 */
final readonly class AccountSkillsReader implements PageReader
{
    public function __construct(private IntegrationRequest $request, private Journal $journal, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        foreach ($this->sources() as $source) {
            return $source->skillsFor($this->current->actor(), $this->request->account());
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $place = RecordReference::of($this->request->account());
        $signals = [['broadcastName' => DataResolver::broadcastNameAt(IntegrationAccountEvent::class, $place)]];

        foreach ($this->sources() as $source) {
            array_push($signals, ...$source->reloadSignals());
        }

        return $signals;
    }

    /**
     * Whoever gives the skills; none while skills are off.
     *
     * @return list<AccountSkillSource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(AccountSkillSource::class)->make();
    }
}
