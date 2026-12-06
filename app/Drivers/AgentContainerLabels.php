<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Docker\Dtos\ContainerInspection;
use App\Sessions\Models\SessionTurn;

final readonly class AgentContainerLabels
{
    public const string TURN_LABEL = 'journal.turn';

    public const string SESSION_LABEL = 'journal.session';

    public const string WORK_LABEL = 'journal.work';

    public static function belongsToTurn(ContainerInspection $found, SessionTurn $turn): bool
    {
        $matchesBinding = $turn->container_id === null || $turn->container_id === $found->id;

        return $matchesBinding && $found->hasLabel(self::TURN_LABEL, $turn->id)
            && $found->hasLabel(self::SESSION_LABEL, $turn->session_id);
    }
}
