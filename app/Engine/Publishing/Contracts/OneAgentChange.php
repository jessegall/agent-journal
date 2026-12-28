<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\States\Contracts\OneActorChange;

/**
 * An event after which only the agent it names may get other files.
 */
interface OneAgentChange extends OneActorChange {}
