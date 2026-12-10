<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

/**
 * The kinds of stream-json event the run reads.
 */
enum StreamJsonEventType: string
{
    case Assistant = 'assistant';
    case Result = 'result';
    case ControlResponse = 'control_response';
}
