<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Policies;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Authorization\RecordAuthorizer;
use App\Engine\Records\Commands\EndRecordShare\EndRecordShareCommand;
use App\Engine\Records\Commands\ShareRecord\ShareRecordCommand;
use App\Engine\Records\Commands\ShareRecordWithOnly\ShareRecordWithOnlyCommand;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\Models\RecordShare;
use App\Http\Actions\ReaderActionAddress;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Policies\ArtifactPolicy;
use Domain\Artifacts\Tests\Support\AssertsArtifactRights;
use Domain\Artifacts\Tests\Support\SeedsArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactPolicy::class)]
final class ArtifactPolicyTest extends EngineTestCase
{
    use AssertsArtifactRights;
    use SeedsArtifacts;
    use SeedsAssignments;

    public function test_each_actor_may_do_what_its_place_allows_and_sharing_adds_reading_until_it_ends(): void
    {
        $user = $this->actor();
        [$parent, $agent] = $this->assignedFamily();
        $below = $this->childOf($agent);
        $other = $this->agentActor();
        $shared = $this->agentActor();
        $secondUser = $this->newActor();
        $owner = $this->makeOwner($this->newActor());
        $artifact = $this->artifactOf($agent);

        $rows = [
            'its agent' => [$agent, true, true, false],
            'the agent above' => [$parent, true, true, false],
            'the agent below' => [$below, false, false, false],
            'another agent' => [$other, false, false, false],
            'the agent it gets shared with' => [$shared, false, false, false],
            'its user' => [$user, true, true, true],
            'another user' => [$secondUser, true, true, true],
            'an owner of the journal' => [$owner, true, true, true],
        ];

        $this->assertRights($artifact->id, $rows);

        $record = "artifact:{$artifact->id}";
        $audience = Audience::ofActor($shared->actorId());

        $this->asActor($agent, fn () => $this->dispatch(new ShareRecordCommand($record, $audience)));

        $sharedRows = [
            ...$rows,
            'the agent it gets shared with' => [$shared, true, false, false],
        ];

        $this->assertRights($artifact->id, $sharedRows);

        $this->asActor($agent, fn () => $this->dispatch(new EndRecordShareCommand($record, $audience)));

        $this->assertRights($artifact->id, $rows);
    }

    public function test_only_who_it_belongs_to_shares_it_and_a_hidden_one_answers_as_one_that_never_was(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $other = $this->agentActor();
        $artifact = $this->artifactOf($agent);
        $audience = Audience::ofActor($other->actorId());

        foreach ([$artifact->id, '01aaaaaaaaaaaaaaaaaaaaaaaa'] as $id) {
            $share = new ShareRecordCommand("artifact:{$id}", $audience);
            $refusal = ShareRefused::notYours("artifact:{$id}")->getMessage();

            try {
                $this->asActor($other, fn () => $this->dispatch($share));

                $this->fail('The share was not refused.');
            } catch (ShareRefused $refused) {
                $this->assertSame($refusal, $refused->getMessage());
            }
        }

        $this->assertSame(0, RecordShare::query()->count());
    }

    public function test_a_second_user_shares_it_from_a_page(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $artifact = $this->artifactOf($agent);

        $this->actor();

        $mine = $this->agentActor();

        $address = ReaderActionAddress::withoutRecord(ShareRecordWithOnlyCommand::class, [
            'record' => "artifact:{$artifact->id}",
        ]);

        $this->post($address, ['audiences' => ["actor:{$mine->actorId()}"]])->assertSessionHasNoErrors();

        $this->assertSame(1, RecordShare::query()->count());
    }

    public function test_the_record_authorizer_allows_every_user_and_no_other_agent(): void
    {
        $this->actor();

        $artifact = $this->artifactOf($this->agentActor());
        $secondUser = $this->actor();
        $other = $this->agentActor();
        $authorizer = $this->app->make(RecordAuthorizer::class);

        foreach ([Authorize::Read, Authorize::Update, Authorize::Delete] as $ability) {
            $policy = new Policy(Artifact::class, $ability);

            $this->assertTrue($authorizer->allows($secondUser, $policy, $artifact->id));
            $this->assertFalse($authorizer->allows($other, $policy, $artifact->id));
        }
    }

    public function test_every_signed_in_person_shares_any_artifact_by_link_and_nobody_else_does(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $artifact = $this->artifactOf($agent);
        $model = Artifact::query()->findOrFail($artifact->id);
        $policy = $this->app->make(ArtifactPolicy::class);
        $second = $this->newActor();

        $this->assertFalse($policy->use($agent, $model));

        $this->actingAs($second);
        $this->current()->actAs($second);

        $this->assertTrue($policy->use($second, $model));

        $this->asActor($agent, fn () => $this->assertFalse($policy->use($agent, $model)));
        $this->asActor($agent, fn () => $this->assertFalse($policy->use($second, $model)));
    }
}
