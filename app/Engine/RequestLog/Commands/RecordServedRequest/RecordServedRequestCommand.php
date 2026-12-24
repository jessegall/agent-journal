<?php

declare(strict_types=1);

namespace App\Engine\RequestLog\Commands\RecordServedRequest;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\RequestLog\Data\RecordServedRequestData;
use App\Engine\RequestLog\Resources\RequestLogEntryResource;

/**
 * Records a request the journal served.
 *
 * @extends Command<RequestLogEntryResource>
 */
final readonly class RecordServedRequestCommand extends Command
{
    /**
     * @param  Option<Actor>  $actor
     */
    public function __construct(public RecordServedRequestData $data, public Option $actor = new None()) {}
}
