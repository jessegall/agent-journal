<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Hooks;

use App\Deprecated\Http\Agents\TerminalWake;
use Illuminate\Http\Response;

/**
 * @deprecated
 */
final readonly class TerminalWakeController
{
    public function __invoke(TerminalWake $wake): Response
    {
        return $wake->response();
    }
}
