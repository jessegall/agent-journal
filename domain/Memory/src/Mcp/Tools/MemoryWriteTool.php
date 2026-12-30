<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
use Domain\Memory\Resources\MemoryResource;
use Domain\Memory\Support\PermanentReview;
use Override;

/**
 * A tool that saves a memory and answers with it, and with the review once the agent keeps more permanent memories than
 * the user set.
 */
abstract class MemoryWriteTool extends CommandTool
{
    public function __construct(private readonly PermanentReview $permanents) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function noteOf(mixed $output): Option
    {
        if (! $output instanceof MemoryResource) {
            return new None();
        }

        return $this->permanents->noteAfterSaving($output);
    }
}
