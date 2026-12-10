<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts;

/**
 * What a new state starts from: the one value its constructor takes before its collaborators, such as the task an agent
 * takes up. A state names what it can start from by the payload types of that parameter.
 *
 * @deprecated
 */
interface StartPayload {}
