<?php

declare(strict_types=1);

namespace App\Deprecated\States\Contracts\Work;

/**
 * A state that holds something for its session without asking anything of the agent, such as the project it works in:
 * an agent with only base and passive states live rests, and work may still be offered to it.
 *
 * @deprecated
 */
interface PassiveState {}
