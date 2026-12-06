<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Requests\Setups\SetupRequest;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where the owner stands in the setup run the address names.
 *
 * @extends Resolver<SetupCursorData>
 */
#[Scoped]
final class SetupCursorResolver extends Resolver
{
    public function __construct(
        private readonly SetupRequest $request,
        private readonly SetupCatalogue $setups,
    ) {}

    protected function resolveValue(): SetupCursorData
    {
        $run = SetupRun::findOfOwner($this->request->runId());
        $setup = $this->setups->find($run->setup_key);
        $step = $setup->step($run->step_key);
        $stageCount = $setup->stageCount();

        return new SetupCursorData(
            runId: $run->id,
            revision: $run->revision,
            stepKey: $run->step_key,
            setupTitle: $setup->title,
            stage: $step->stage,
            stageCount: $stageCount,
            isLast: $step->isLast,
            dismissLabel: 'Skip',
        );
    }
}
