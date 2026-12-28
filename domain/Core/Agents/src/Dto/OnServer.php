<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * The journal's own server, where an agent works in a container.
 */
final class OnServer extends JournalDto implements AgentPlace {}
