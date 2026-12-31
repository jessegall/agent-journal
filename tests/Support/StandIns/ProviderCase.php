<?php

declare(strict_types=1);

namespace Tests\Support\StandIns;

/**
 * How the provider behind a stand-in of a program behaves for a model, under the names of tests/ProviderStandIn.
 */
enum ProviderCase: string
{
    case Answers = 'answers';

    // Refused again and again, until the program chooses to wait for minutes.
    case Overloaded = 'overloaded';

    // Refused once, and answered at the next try.
    case OverloadedOnce = 'overloaded-once';

    case Silent = 'silent';

    // Refused after the agent used a tool.
    case OverloadedAfterWork = 'overloaded-after-work';

    // Its program is killed after the agent used a tool.
    case GoneAfterWork = 'gone-after-work';
}
