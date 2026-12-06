<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\StartSequenceRun;

use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Scopes\ActorScope;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Sequences\Commands\StartSequence\StartSequenceCommand;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceResolver;
use Domain\Sequences\Support\SequenceScriptRunner;
use Generator;

#[AtomicChildren('A sequence run is recorded only when it starts.')]
final readonly class StartSequenceRunHandler extends SequenceCommandHandler
{
    /**
     * @param SequenceResolver<mixed> & RecordResolver<Sequence> $sequence
     * @param ScriptTemplateResolver<mixed> & CollectionResolver<ScriptTemplate> $templates
     */
    public function __construct(
        private SequenceScriptRunner $scripts,
        #[Scoped([new ActorScope(new EntryValue('authentication.actor'))])]
        private ScriptTemplateResolver & CollectionResolver $templates,
        #[Scoped([new IdScope(new EntryValue('command.sequenceId'))])]
        private SequenceResolver&RecordResolver $sequence,
    ) {}

    /** @return Generator<int, StartSequenceCommand, mixed, string> */
    public function handle(StartSequenceRunCommand $command): Generator
    {
        $sequence = $this->sequence->resolve();
        $templates = $this->templates->resolve();
        $scripts = $this->scripts->snapshot($sequence, $templates);
        $run = SequenceRun::createForDefinition($sequence, $scripts);

        yield from Child::run(new StartSequenceCommand($run->id, $command->sessionId));

        return $run->id;
    }
}
