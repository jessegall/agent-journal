<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Assignments;

use App\Agents\Models\Agent;
use App\Deprecated\Assignments\AssignmentGroup;
use App\Deprecated\Assignments\AssignmentOutcome;
use App\Deprecated\Assignments\AssignmentSet;
use App\Deprecated\Assignments\Enums\AssignmentOutcomeType;
use App\Deprecated\Assignments\Exceptions\AssignmentGroupTooLarge;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Assign\AssignmentReference;
use App\Deprecated\Support\AssignmentResult;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Exceptions\InvalidAssignmentPage;
use App\Deprecated\Support\IdListPage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Deprecated\Support\TestActorFactory;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * The public assignment values: identities and pages refuse bad input when they are built, a group keeps each record
 * once under its limit, and a set answers an absent assignment as an empty Option.
 */
final class AssignmentValuesTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidRecords(): iterable
    {
        yield 'no alias' => ['', TestId::of(1)];
        yield 'a class name' => ['App\\Domain\\Tasks\\Models\\Task', TestId::of(1)];
        yield 'no owner part' => ['task', TestId::of(1)];
        yield 'a number for an id' => ['tasks.task', '12'];
        yield 'a word for an id' => ['tasks.task', 'not-a-ulid'];
    }

    #[DataProvider('invalidRecords')]
    public function test_a_record_identity_refuses_a_bad_type_or_id(string $type, string $id): void
    {
        $this->expectException(ValidationException::class);

        RecordIdentity::read($type, $id);
    }

    public function test_a_user_and_an_agent_with_the_same_id_are_different_actors(): void
    {
        $user = TestActorFactory::userIdentity(7);

        $this->assertFalse($user->isSameAs(TestActorFactory::agentIdentity(7)));
        $this->assertTrue($user->isSameAs(TestActorFactory::userIdentity(7)));
    }

    public function test_a_group_holds_its_root_and_each_record_once(): void
    {
        $root = TestActorFactory::record('plans.plan', 3);
        $task = TestActorFactory::record('tasks.task', 12);

        $group = AssignmentGroup::of(
            $root,
            [$task, TestActorFactory::record('plans.plan', 3), TestActorFactory::record('tasks.task', 12)],
        );

        $this->assertSame([$root, $task], $group->records);
    }

    public function test_a_group_of_more_than_a_thousand_records_is_refused(): void
    {
        $records = array_map(fn (int $number) => TestActorFactory::record('tasks.task', $number), range(1, 1000));

        $this->expectException(AssignmentGroupTooLarge::class);

        AssignmentGroup::of(TestActorFactory::record('plans.plan', 1), $records);
    }

    /**
     * @return iterable<string, array{int|null, int}>
     */
    public static function invalidPages(): iterable
    {
        yield 'no entries' => [null, 0];
        yield 'too many entries' => [null, 101];
        yield 'a cursor that is no id' => ['12', 20];
    }

    #[DataProvider('invalidPages')]
    public function test_a_page_refuses_a_bad_limit_or_cursor(string|null $afterId, int $limit): void
    {
        $this->expectException(InvalidAssignmentPage::class);

        new IdListPage($afterId, $limit);
    }

    public function test_a_set_finds_a_records_assignment_or_replies_none(): void
    {
        $task = TestActorFactory::record('tasks.task', 12);
        $assignment = new Assignment(
            $task,
            new AssignmentReference(TestId::of(42), new AssigneeIdentity(Agent::storedType(), TestId::of(7))),
        );
        $set = new AssignmentSet([$assignment]);

        $this->assertSame($assignment, $set->forRecord(TestActorFactory::record('tasks.task', 12))->get());
        $this->assertTrue($set->forRecord(TestActorFactory::record('tasks.task', 13))->isEmpty());
    }

    public function test_a_result_counts_its_outcomes_by_type(): void
    {
        $result = new AssignmentResult([
            new AssignmentOutcome(TestActorFactory::record('tasks.task', 1), null, AssignmentOutcomeType::Unchanged),
            new AssignmentOutcome(TestActorFactory::record('tasks.task', 2), null, AssignmentOutcomeType::SkippedFinished),
            new AssignmentOutcome(TestActorFactory::record('tasks.task', 3), null, AssignmentOutcomeType::SkippedFinished),
        ], []);

        $this->assertSame(2, $result->count(AssignmentOutcomeType::SkippedFinished));
        $this->assertFalse($result->hasChanges());
    }
}
