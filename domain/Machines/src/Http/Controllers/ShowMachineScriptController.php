<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Controllers;

use Domain\Machines\Http\Requests\ShowMachineScriptRequest;
use Domain\Machines\Models\MachineOffer;
use Illuminate\Http\Response;

/**
 * Gives the script of a line, the same text for as long as the line lives.
 */
final readonly class ShowMachineScriptController
{
    /**
     * The script; a line that ended is a page that does not exist.
     */
    public function __invoke(ShowMachineScriptRequest $request): Response
    {
        $offer = MachineOffer::query()->open()->findOrFail($request->number());

        return new Response($offer->script, Response::HTTP_OK, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
