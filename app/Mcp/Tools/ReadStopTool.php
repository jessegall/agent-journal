<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * Gives an agent why the journal kept its turn going, which its terminal does not show.
 */
#[WholeOutput]
#[AlwaysLoaded]
#[SafeWithOutsiders]
#[Name('stops_read')]
#[UseWords('core.mcp.tools.read_stop.done')]
#[Description('core.mcp.tools.read_stop.description')]
final class ReadStopTool extends JournalTool
{
    /**
     * Gives the text of the newest refused stop of the run that calls.
     */
    public function handle(CurrentRun $run, DriverRunStore $runs): Response
    {
        $text = $run->origin()
            ->flatMap($runs->newestRefusalOf(...))
            ->getOrElse(__('core.mcp.tools.read_stop.nothing'));

        return Response::text($text);
    }
}
