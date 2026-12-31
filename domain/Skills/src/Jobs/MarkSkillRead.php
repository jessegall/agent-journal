<?php

declare(strict_types=1);

namespace Domain\Skills\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Mcp\Tools\ReadSkillTool;

/**
 * Marks a read skill in the chat of the run that read it: the skill's name for anyone in the chat, and the body that
 * was delivered for its dialog.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkSkillRead implements Job
{
    /**
     * The key of the skill read a chat marks.
     */
    public const string KEY = 'skills.read';

    public function __construct(public RunOrigin $origin, public string $id, public SkillReadingData $reading) {}

    /**
     * Writes the mark in the chat of the run.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->mark(
            $this->origin,
            self::class,
            ReadSkillTool::class,
            $this->id,
            self::KEY,
            $this->reading->shownName(),
            [
                ...$this->reading->toArray(),
                'reason' => $this->reading->reason->getOrElse(null),
            ],
        );
    }
}
