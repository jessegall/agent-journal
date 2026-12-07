<?php

declare(strict_types=1);

namespace App\Skills;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Resolvers\Skills\SkillRequestResolver;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Contracts\SkillCondition;
use App\Skills\Data\SkillRevisionResult;
use App\Skills\Dtos\SkillDraft;
use App\Skills\Dtos\SkillOwner;
use App\Skills\Exceptions\SkillRequestReused;
use App\Skills\Models\Skill;
use App\Skills\Models\SkillRequest;
use App\Skills\Models\SkillRevision;
use App\Support\Resolver\Attributes\Resolver;
use Closure;

/**
 * What every stored skill write shares: the acting user, the replay of a request id it already answered, the check of a
 * draft against the condition tree and the renderer's limits, and the after-commit event.
 */
final readonly class StoredSkillWriter
{
    public const string EVERYONE = '{"type":"everyone","version":1}';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SkillRequestResolver $request,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,
        private ConditionTree $conditions,
        private CanonicalRenderer $renderer,

    ) {}

    public function author(): ActorReference
    {
        return $this->actors->actor();
    }

    /**
     * The result of the request id when it was answered before with the same input, or of the write it runs now.
     *
     * @param  Closure(): SkillRevision  $write
     *
     * @throws SkillRequestReused when the id was used for other input
     */
    public function once(string $requestId, string $inputDigest, Closure $write): SkillRevisionResult
    {
        $author = $this->author();
        $found = $this->request->forActorRequest($author, $requestId)->optional()->resolve();

        if ($found->isDefined()) {
            $repeatedRequest = $found->get();

            return $this->repeatRequest($repeatedRequest, $requestId, $inputDigest);
        }

        $revision = $write();
        SkillRequest::create($author, $requestId, $inputDigest, $revision);

        return $this->resultOf($revision, $requestId);
    }

    /**
     * Writes the draft as the skill's next revision and makes it current.
     */
    public function appendRevision(
        Skill $skill,
        SkillDraft $draft,
        SkillCondition $condition,
        ActorReference $author,
        string|null $sourceKey = null,
        string|null $sourceDigest = null,
    ): SkillRevision {
        $number = $skill->next_revision_number;
        $revision = $skill->createSkillRevision($draft, $condition, $author, $sourceKey, $sourceDigest, $number);
        $skill->makeCurrent($revision);

        return $revision;
    }

    /**
     * Appends an earlier revision's content as the next revision, with its condition checked again today.
     */
    public function restoreFrom(
        Skill $skill,
        SkillRevision $repeatedRequest,
        SkillCondition $condition,
        ActorReference $author,
    ): SkillRevision {
        return $this->appendRevision(
            $skill,
            $repeatedRequest->draft,
            $condition,
            $author,
            $repeatedRequest->source_key,
            $repeatedRequest->source_digest,
        );
    }

    /**
     * The draft's condition, Everyone when it names none, after the draft passed every limit the renderer checks.
     */
    public function checkedCondition(string $key, SkillDraft $draft): SkillCondition
    {
        $condition = $this->conditions->fromJson(trim($draft->condition) === '' ? self::EVERYONE : $draft->condition);
        $this->renderer->render(new DraftSkill($key, $draft, $condition), SkillOwner::stored());

        return $condition;
    }

    private function resultOf(SkillRevision $revision, string $requestId): SkillRevisionResult
    {
        $revisionResource = $revision->asResource();

        $skill = SkillResolver::one($revisionResource->skillId)->resolve();
        $skillResource = $skill->asResource();

        return new SkillRevisionResult(
            $skillResource->id,
            $skillResource->number,
            $revisionResource->revision,
            true,
            $requestId,
        );
    }

    private function repeatRequest(SkillRequest $repeatedRequest, string $requestId, string $inputDigest): SkillRevisionResult
    {
        if ($repeatedRequest->hasInputDigest($inputDigest)) {
            $repeatedRequest->assertHasRevision();
            $repeatedRevision = $repeatedRequest->revision;

            return $this->resultOf($repeatedRevision, $requestId);
        }

        throw SkillRequestReused::for($requestId);
    }
}
