<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Setups;

use App\Http\Pages\PageObject;
use App\Http\Requests\Setups\SetupRequest;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The page class of the step the viewer's setup run stands at.
 *
 * @extends AbstractResolver<class-string<PageObject>>
 */
#[Scoped]
final class SetupStepPageResolver extends AbstractResolver
{
    public function __construct(
        private readonly SetupRequest $request,
        private readonly SetupCatalogue $setups,
    ) {}

    /**
     * @return class-string<PageObject>
     */
    protected function resolveValue(): string
    {
        $run = SetupRunResolver::ownedWithId($this->request->runId())->resolve();

        $setup = $this->setups->find($run->setup_key);

        return $setup->pageOf($run->step_key);
    }
}
