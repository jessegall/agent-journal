<?php

declare(strict_types=1);

namespace App\Skills\Commands\RetireSkill;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\CanonicalRenderer;
use App\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;
use App\Skills\Commands\Support\WritesStoredSkills;
use App\Skills\ConditionTree;
use App\Skills\Data\SkillRecipient;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Models\Skill;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\FixedValue;
use Generator;

#[Atomic]
final readonly class RetireSkillHandler implements CommandHandler
{
    use WritesStoredSkills;

    /**
     * @param  SkillResolver<Skill>  $skill
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('skill'), Lock, Load('currentRevision')]
        #[Scoped(SkillResolver::VISIBLE_IN, new FixedValue(SkillRecipient::ENVIRONMENT))]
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

        $skill = $this->skill->resolve();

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
