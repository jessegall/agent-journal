<?php

declare(strict_types=1);

namespace Domain\Skills\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Http\Pages\Enums\MarkStep;
use Domain\Chat\ChatApi;
use Domain\Chat\ChatDomain;
use Domain\Chat\Dto\MarkContent;
use Domain\Chat\Dto\MarkSource;
use Domain\Skills\Dto\SkillReading;
use Domain\Skills\Mcp\Tools\ReadSkillTool;

/**
 * Marks a read skill in the chat of the run that read it: the skill's name for anyone in the chat, and the body that
 * was delivered for its dialog.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkSkillRead implements DisplayOnly, Job
{
    /**
     * The key of the skill read a chat marks.
     */
    public const string KEY = 'skills.read';

    public function __construct(public RunOrigin $origin, public string $id, public SkillReading $reading) {}

    /**
     * Writes the mark in the chat of the run.
     */
    public function handle(ChatApi $chat): void
    {
        $source = new MarkSource($this->origin, self::class, ReadSkillTool::class, MarkStep::Completed, $this->id);

        $chat->mark($source, self::KEY, new MarkContent($this->reading->toPayload(), new Some($this->reading->name)));
    }
}
