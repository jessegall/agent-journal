<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RecordSkillRequest;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Skills\SkillCommand;

/**
 * Keeps which revision an author's request id wrote, so a retry with the same input answers it again. Only making,
 * revising and retiring a skill run it.
 *
 * @extends SkillCommand<null>
 *
 * @deprecated
 */
final readonly class RecordSkillRequestCommand extends SkillCommand
{
    public function __construct(
        public string $skillId,
        public string $revisionId,
        public string $requestId,
        public ActorReference $author,
        public string $inputDigest,
    ) {}
}
