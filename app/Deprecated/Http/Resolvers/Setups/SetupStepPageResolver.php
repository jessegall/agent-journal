<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Setups;

use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Http\Requests\Setups\SetupRequest;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\SetupCatalogue;
use App\Deprecated\Support\Resolver\AbstractResolver;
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
        $run = SetupRunResolver::one($this->request->runId())->resolve();

        $setup = $this->setups->find($run->setup_key);

        return $setup->pageOf($run->step_key);
    }
}
