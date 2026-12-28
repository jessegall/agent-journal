<?php

declare(strict_types=1);

namespace Domain\Projects\Exceptions;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Drivers\Exceptions\StartNotReady;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * An agent's turn waits for the writer to release its project folder.
 */
final class FolderLocked extends StartNotReady
{
    /**
     * Keeps the refusal that named the writer holding the folder.
     */
    public static function forTurn(ProjectRefused $refusal): self
    {
        return new self($refusal->refusal, $refusal->getMessage(), previous: $refusal);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function secondsUntilReady(): Option
    {
        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function step(): StartStep
    {
        return StartStep::WaitForFolder;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holderName(): Option
    {
        $refusal = $this->getPrevious();

        if ($refusal instanceof ProjectRefused) {
            return $refusal->holderName();
        }

        return new None();
    }
}
