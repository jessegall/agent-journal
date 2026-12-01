<?php

declare(strict_types=1);

namespace Domain\Sequences;

use App\Access\Contracts\PolicyProvider;
use App\Access\Values\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Concerns\HasStates;
use App\Declarations\Page;
use App\Declarations\PageActions;
use App\Navigation\Contracts\DraftProducerProvider;
use App\Navigation\Contracts\NavigationProvider;
use App\Navigation\Contracts\PageProvider;
use App\Navigation\Declarations\NavigationItem;
use App\Navigation\Enums\Icon;
use App\Records\Contracts\StateProvider;
use App\Skills\Contracts\SkillProvider;
use App\Support\Domain;
use App\Support\Exports;
use Domain\Sequences\Events\SequenceStarted;
use Domain\Sequences\Http\Controllers\ChangeSequenceController;
use Domain\Sequences\Http\Controllers\DefineSequenceController;
use Domain\Sequences\Http\Controllers\SequencesController;
use Domain\Sequences\Policies\SequencePolicy;
use Domain\Sequences\Policies\SequenceRunPolicy;
use Domain\Sequences\Support\SequenceDraftProducer;
use Domain\Sequences\Support\Skills\SequencesSkill;
use Domain\Sequences\Support\States\FollowSequenceState;

final class SequencesDomain extends Domain implements
    DraftProducerProvider,
    NavigationProvider,
    PageProvider,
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

    /**
     * The run page, reached by a run's own link, and the Sequences page the sidebar opens.
     */
    public function pages(): array
    {
        return [
            Page::build()
                ->key('index')
                ->title('Sequences')
                ->icon(Icon::Sequence)
                ->controller([SequencesController::class, 'index'])
                ->finish()
                ->actions(fn (PageActions $actions) => $actions
                    ->post('create', DefineSequenceController::class, 'define-sequence')),
            Page::build()
                ->key('new')
                ->title('New sequence')
                ->icon(Icon::Sequence)
                ->controller([SequencesController::class, 'create'])
                ->finish()->at('new'),
            Page::build()
                ->key('runs')
                ->title('Runs')
                ->icon(Icon::Activity)
                ->controller([SequencesController::class, 'runs'])
                ->finish()->at('runs'),
            Page::build()
                ->key('edit')
                ->title('Edit steps')
                ->icon(Icon::Sequence)
                ->controller([SequencesController::class, 'edit'])
                ->finish()->at('{sequence}/edit'),
            Page::build()
                ->key('sequence')
                ->title('Sequence')
                ->icon(Icon::Sequence)
                ->controller([SequencesController::class, 'show'])
                ->finish()
                ->at('{sequence}')
                ->actions(fn (PageActions $actions) => $actions
                    ->patch('{sequence}', ChangeSequenceController::class, 'change-sequence')),
            Page::build()
                ->key('run')
                ->title('Sequence run')
                ->icon(Icon::Activity)
                ->controller([SequencesController::class, 'run'])
                ->finish()->at('runs/{run}'),
        ];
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
