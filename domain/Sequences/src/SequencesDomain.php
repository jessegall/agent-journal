<?php

declare(strict_types=1);

namespace Domain\Sequences;

use App\Access\Contracts\PolicyProvider;
use App\Access\Data\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Http\Navigation\Contracts\DraftProducerProvider;
use App\Http\Navigation\Contracts\NavigationProvider;
use App\Http\Navigation\Declarations\NavigationItem;
use App\Http\Navigation\Enums\Icon;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use App\Support\Domain;
use App\Support\Eloquent\Concerns\HasStates;
use App\Support\Exports;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\Policies\SequenceRunPolicy;
use Domain\Sequences\Support\SequenceDraftProducer;
use Domain\Sequences\Support\Skills\SequencesSkill;
use Domain\Sequences\Support\States\FollowSequenceState;

final class SequencesDomain extends Domain implements
    DraftProducerProvider,
    NavigationProvider,
    PolicyProvider,
    SkillProvider,
    StateProvider
{
    use HasStates;

    public function description(): string
    {
        return 'Steps an agent follows one at a time.';
    }

    public function draftProducers(): array
    {
        return ['sequence' => SequenceDraftProducer::class];
    }

    public function policies(): array
    {
        return [
            new PolicyDefinition(
                SequenceRunPolicy::class,
                [AccessType::Create, AccessType::Edit],
            ),
            new PolicyDefinition(
                SequencePolicy::class,
                [AccessType::Read, AccessType::Create, AccessType::Edit],
            ),
        ];
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [];
    }

    public function navigation(): array
    {
        return [NavigationItem::link('index', 'Sequences', 'sequences.index', Icon::Sequence, position: 40)];
    }

    public function exports(): Exports
    {
        return Exports::make()
            ->events(SequenceStarted::class)
            ->build();
    }

    public function states(): array
    {
        return [FollowSequenceState::class];
    }

    public function skills(): array
    {
        return [SequencesSkill::class];
    }
}
