<?php

declare(strict_types=1);

namespace App\Http\Controllers\Terminal;

use App\Projects\Support\TerminalBundle;
use Illuminate\Http\Response;

/**
 * Serves the launcher bundle a linked folder's stub asked for by its digest; a digest the journal does not serve is
 * not found.
 */
final readonly class TerminalBundleController
{
    public function __invoke(TerminalBundle $bundle, string $digest): Response
    {
        $archive = $bundle->archiveOf($digest);

        if ($archive === null) {
            return new Response('', 404);
        }

        return new Response($archive, 200, ['Content-Type' => 'application/x-tar', 'Cache-Control' => 'no-store']);
    }
}
