<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Takes the next lines an agent shows in its terminal, from the hook relay of its driver.
 */
final readonly class RunTextController
{
    public function __construct(private RunTextLog $texts) {}

    /**
     * Adds the lines to the texts of the run that reports them.
     */
    public function __invoke(Request $request): Response
    {
        $origin = ActAsDriverRun::runOf($request)->origin();
        $piece = RunTextPieceData::validateAndCreate($request->json()->all());

        $this->texts->add($origin, $piece);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
