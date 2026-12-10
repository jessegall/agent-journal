<?php

declare(strict_types=1);

namespace App\Skills\Commands\AppendSkillRevision;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Skills\Dtos\SkillDraft;
use App\Skills\SkillCommand;
use App\Support\Data\RecordIdentity;

/**
 * Writes a checked draft as a skill's next revision and makes it current; a copy or a restore names its source.
 * Only making, copying, revising and restoring a skill run it. Answers the revision.
 *
 * @extends SkillCommand<RecordIdentity>
 */
#[HandledBy(AppendSkillRevisionHandler::class)]
final readonly class AppendSkillRevisionCommand extends SkillCommand
{
    public function __construct(
        public string $skillId,
        public SkillDraft $draft,
        public ActorReference $author,
        public string|null $sourceKey = null,
        public string|null $sourceDigest = null,
    ) {}
}
