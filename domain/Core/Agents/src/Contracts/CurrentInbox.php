<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents;
use Illuminate\Container\Attributes\Bind;

/**
 * The inbox the acting agent works in now, known from the run behind the request, also in a job that request queued.
 */
#[Bind(Agents\CurrentInbox::class)]
interface CurrentInbox
{
    /**
     * The id of the inbox; none for a user, and for an agent whose run is about something else.
     *
     * @return Option<string>
     */
    public function id(): Option;
}
