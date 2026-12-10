<?php

declare(strict_types=1);

namespace App\Http\Navigation\Contracts;

/**
 * A fact that refreshes the agents' activity feed and every window that shows it.
 */
interface AgentActivityUpdate extends ClientUpdate {}
