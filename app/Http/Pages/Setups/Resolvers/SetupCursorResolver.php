<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Requests\Setups\SetupRequest;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\SetupCatalogue;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where the owner stands in the setup run the address names.
 *
 * @extends PageDataResolver<SetupCursorData>
 */
#[Scoped]
final class SetupCursorResolver extends PageDataResolver
{
    public function __construct(
        private readonly SetupRequest $request,
        private readonly SetupCatalogue $setups,
    ) {}

    protected function resolveValue(): SetupCursorData
    {
        $run = SetupRunResolver::ownedWithId($this->request->runId())->resolve();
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
