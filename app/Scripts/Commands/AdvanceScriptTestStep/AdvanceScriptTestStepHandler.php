<?php

declare(strict_types=1);

namespace App\Scripts\Commands\AdvanceScriptTestStep;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\ScriptTest\ScriptTestDriver;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Resolvers\Scripts\ScriptTestRunResolver;
use App\Scripts\Models\ScriptTestRun;
use App\Scripts\Models\ScriptTestStep;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(ScriptTestRun::class, [
    new IdScope(new EntryValue('command.runId')),
])]

// ----------[ Class ]----------

final readonly class AdvanceScriptTestStepHandler implements CommandHandler
{
    /**
     * @param  ScriptTestRunResolver<ScriptTestRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private ScriptTestRunResolver $run,

        // ----------[ Dependencies ]----------

        private ScriptTestDriver $driver,
        #[Resolver]
        private ScriptEditorBindingResolver $scriptEditorBindingResolver,
        #[Resolver]
        private ProfileRevisionRetirementResolver $profileRevisionRetirementResolver,

    ) {}

    public function handle(AdvanceScriptTestStepCommand $command): bool
    {
        $run = $this->run->resolve();
        $next = $run->frame->nextOrdinal - 1;

        if ($run->cancelled || ! isset($run->scenario->steps[$next])) {
            return false;
        }

        if ($this->wasEditorRemoved($run) || $this->profileRevisionRetirementResolver->isRetired($run->profile_key, $run->profile_revision)->resolve()) {
            $run->cancel();

            return false;
        }

        $result = $this->driver->runStep($run, $next);
        ScriptTestStep::create($run, $result);
        $run->advance($result);

        return true;
    }

    private function wasEditorRemoved(ScriptTestRun $run): bool
    {
        $author = ActorReference::fromStored($run->author_type, $run->author_id);

        if (! ActorAbility::EditsScriptsThroughBinding->isHeldBy($author)) {
            return false;
        }

        $binding = $this->scriptEditorBindingResolver->currentForAgent($author->id)->optional()->resolve();
        $profileKey = $run->profile_key;
        $runBinding = $binding->filter(static fn (ScriptEditorBinding $current) => $current->profile_key === $profileKey);

        return $runBinding->isEmpty();
    }
}
