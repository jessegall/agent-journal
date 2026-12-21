<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Drivers\Exceptions\StartNotReady;
use Override;

/**
 * The refusal of a turn while the agent's folder is still being prepared, which lifts once the folder is ready.
 */
final class FolderPreparing extends StartNotReady
{
    /**
     * As long as a copy of a large project takes.
     */
    private const int SECONDS_UNTIL_READY = 10 * 60;

    /**
     * The refusal with what the agent says in its chat meanwhile.
     */
    public static function refusal(): self
    {
        return new self('project.folder_preparing', __('projects.refused.folder_preparing'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondsUntilReady(): int
    {
        return self::SECONDS_UNTIL_READY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function waitsForImage(): bool
    {
        return false;
    }
}
