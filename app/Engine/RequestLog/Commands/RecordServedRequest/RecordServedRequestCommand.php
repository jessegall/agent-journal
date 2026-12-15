<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Commands\RecordServedRequest;

use App\Engine\Bus\Command;
use App\Engine\RequestLog\Data\RecordServedRequestData;

/**
 * Records a request the journal served.
 */
final readonly class RecordServedRequestCommand extends Command
{
    public function __construct(public RecordServedRequestData $data) {}
}
