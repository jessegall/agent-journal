<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Commands\RetireSkill;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Skills\SkillResolver;
use App\Deprecated\Skills\CanonicalRenderer;
use App\Deprecated\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;
use App\Deprecated\Skills\Commands\Support\WritesStoredSkills;
use App\Deprecated\Skills\ConditionTree;
use App\Deprecated\Skills\Data\SkillRevisionResult;
use App\Deprecated\Skills\Models\Skill;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Skills\Commands\RetireSkill\RetireSkillCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class RetireSkillHandler implements CommandHandler
{
    use WritesStoredSkills;

    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision')]
        private SkillResolver $skill,

        // ----------[ Dependencies ]----------

        private ConditionTree $conditions,
        private CanonicalRenderer $renderer,

    ) {}

    /**
     * @return Generator<int, RecordSkillRequestCommand, mixed, SkillRevisionResult>
     */
    public function handle(RetireSkillCommand $command): Generator
    {
        $author = $command->actor();
        $requestId = $command->requestId;

        $retireInput = "retire|{$command->skill}|{$command->expectedRevision}";
        $inputDigest = hash('sha256', $retireInput);
        $repeated = $this->repeatedResult($author, $requestId, $inputDigest);

        if ($repeated->isDefined()) {
            return $repeated->get();
        }

        $skill = $this->skill->visibleIn('main')->byId($command->skill)->resolve();

        $skill->assertHasRevision();

        $revision = $skill->currentRevision;

        $skill->assertWritableAt($revision, $command->expectedRevision);
        $skill->retire($revision);

        yield new RecordSkillRequestCommand(
            $skill->id,
            $revision->id,
            author: $author,
            requestId: $requestId,
            inputDigest: $inputDigest,
        );

        return $this->revisionResultOf($revision, $requestId);
    }
}
