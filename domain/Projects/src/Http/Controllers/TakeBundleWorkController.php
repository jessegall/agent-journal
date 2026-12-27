<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Http\Middleware\ActAsDriverRun;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\Enums\BundleStatus;
use Domain\Projects\Http\Requests\TakeBundleWorkRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Illuminate\Http\JsonResponse;

/**
 * Gives a terminal at most one branch to pack and one returned branch to place in its repository.
 */
final readonly class TakeBundleWorkController
{
    /**
     * The pending branch operations assigned to the caller's run alone.
     */
    public function __invoke(TakeBundleWorkRequest $request): JsonResponse
    {
        $run = ActAsDriverRun::runOf($request);
        $bundles = ProjectBundle::queryUnder(Project::query());

        $waiting = (clone $bundles)->where('source_run_id', $run->id)->where('source', BundleSource::Terminal)
            ->where('status', BundleStatus::Waiting)->oldest('id')->option()->getOrElse(null);

        $returning = $bundles->where('reader_run_id', $run->id)->where('source', BundleSource::Machine)
            ->where('status', BundleStatus::Ready)->oldest('id')->option()->getOrElse(null);

        return new JsonResponse([
            'pack' => $waiting?->asResource(),
            'receive' => $returning?->asResource(),
        ]);
    }
}
