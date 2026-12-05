<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hooks;

use App\Http\Agents\TerminalWake;
use Illuminate\Http\Response;

final readonly class TerminalWakeController
{
    public function __invoke(TerminalWake $wake): Response
    {
        $work = $wake->wait();

        if ($work === null) {
            return new Response('', Response::HTTP_NO_CONTENT);
        }

        return new Response($work, Response::HTTP_OK, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
    }
}
