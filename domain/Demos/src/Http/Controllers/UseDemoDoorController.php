<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Http\Requests\DemoDoorUsedRequest;
use Illuminate\Http\Response;

/**
 * Keeps a run awake that the proxy of the demos saw used.
 */
final readonly class UseDemoDoorController
{
    public function __construct(private DemoRuns $runs) {}

    public function __invoke(DemoDoorUsedRequest $request): Response
    {
        $this->runs->noteUse($request->string('demo')->value(), $request->integer('run'));

        return new Response(status: 204);
    }
}
