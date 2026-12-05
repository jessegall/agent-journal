<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Pages\PageObject;
use App\Http\Pages\Resolver;
use App\Http\Requests\Setups\SetupRequest;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;

/**
 * The page class of the step the viewer's setup run stands at.
 *
 * @extends Resolver<class-string<PageObject>>
 */
final class SetupStepPageResolver extends Resolver
{
    public function __construct(
        private readonly SetupRequest $request,
        private readonly SetupCatalogue $setups,
    ) {}

    /**
     * @return class-string<PageObject>
     */
    public function resolve(): string
    {
        $run = SetupRun::findOfOwner($this->request->runId());

        $setup = $this->setups->find($run->setup_key);

        return $setup->pageOf($run->step_key);
    }
}
