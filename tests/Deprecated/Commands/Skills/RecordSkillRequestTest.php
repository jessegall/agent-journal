<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Skills;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Skills\Commands\RecordSkillRequest\RecordSkillRequestCommand;
use App\Deprecated\Skills\Dtos\SkillDraft;
use App\Deprecated\Skills\Models\SkillRequest;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A request id is kept against the revision it wrote, with the digest of its input.
 */
#[TestsCommand(RecordSkillRequestCommand::class)]
final class RecordSkillRequestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_request_is_kept_against_its_revision(): void
    {
        $owner = $this->journal->owner()->skill('user-notes', new SkillDraft('Notes', 'Read.', [], ''));
        $revision = $owner->skillRevisionOf('user-notes');
        $author = ActorReference::of($this->journal->ownerUser());

        $this->journal->asSystem(new RecordSkillRequestCommand($revision->skill_id, $revision->id, author: $author, requestId: 'request-2', inputDigest: 'digest'));

        $this->assertTrue(SkillRequest::query()->withoutGlobalScopes()->where('request_id', 'request-2')->exists());
    }
}
