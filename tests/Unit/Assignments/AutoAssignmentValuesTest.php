<?php

declare(strict_types=1);

namespace Tests\Unit\Assignments;

use App\Assignments\CandidatesMembers;
use App\Assignments\Enums\CandidatesMembersType;
use App\Assignments\Exceptions\InvalidRecordIds;
use App\Support\Data\CandidatesReference;
use App\Support\OrderedRecordIds;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestActors;
use Tests\Support\TestIds;

/**
 * The auto-assignment values refuse a repeated id and a list past 1,000 ids without echoing an id, keep the order
 * they were given, and Core exports every auto-assignment contract and value so a domain may import them.
 */
final class AutoAssignmentValuesTest extends TestCase
{
    private const string HOSTILE_ID = 'drop table tasks';

    public function test_ordered_candidates_members_keep_their_order(): void
    {
        $members = CandidatesMembers::ordered([TestIds::of(3), TestIds::of(1), TestIds::of(2)]);

        $this->assertSame(CandidatesMembersType::Ordered, $members->type);
        $this->assertSame([TestIds::of(3), TestIds::of(1), TestIds::of(2)], $members->ids->ids);
    }

    public function test_all_candidates_members_list_no_ids(): void
    {
        $members = CandidatesMembers::all();

        $this->assertSame(CandidatesMembersType::All, $members->type);
        $this->assertSame([], $members->ids->ids);
    }

    public function test_ordered_candidates_members_refuse_a_repeated_id_without_naming_it(): void
    {
        try {
            CandidatesMembers::ordered([TestIds::of(1), TestIds::of(2), TestIds::of(1)]);
            $this->fail('A repeated id was accepted.');
        } catch (InvalidRecordIds $refusal) {
            $this->assertStringNotContainsString(TestIds::of(1), $refusal->getMessage());
        }
    }

    public function test_ordered_candidates_members_take_1000_ids_and_refuse_1001(): void
    {
        $this->assertCount(1000, CandidatesMembers::ordered(self::ids(1000))->ids->ids);

        $this->expectException(InvalidRecordIds::class);
        $this->expectExceptionMessage(InvalidRecordIds::tooMany(1001, 1000)->getMessage());

        CandidatesMembers::ordered(self::ids(1001));
    }

    public function test_ordered_record_ids_refuse_something_other_than_a_ulid_without_echoing_it(): void
    {
        try {
            new OrderedRecordIds([self::HOSTILE_ID]);
            $this->fail('A word was accepted as a record id.');
        } catch (InvalidRecordIds $refusal) {
            $this->assertStringNotContainsString(self::HOSTILE_ID, $refusal->getMessage());
        }
    }

    public function test_a_candidates_reference_refuses_repeated_ids(): void
    {
        $this->expectException(InvalidRecordIds::class);

        new CandidatesReference('tasks.named', null, [TestIds::of(1), TestIds::of(1)]);
    }

    public function test_a_candidates_reference_refuses_more_than_1000_ids(): void
    {
        $this->expectException(InvalidRecordIds::class);

        new CandidatesReference('tasks.named', null, self::ids(1001));
    }

    public function test_a_candidates_reference_keeps_its_key_target_and_ids(): void
    {
        $plan = TestActors::record('plans.plan', 7);
        $reference = new CandidatesReference('plans.tasks', $plan, []);
        $named = new CandidatesReference('tasks.named', null, [TestIds::of(2), TestIds::of(1)]);

        $this->assertSame('plans.tasks', $reference->type);
        $this->assertSame($plan, $reference->target);
        $this->assertSame([], $reference->recordIds);
        $this->assertSame([TestIds::of(2), TestIds::of(1)], $named->recordIds);
    }

    /**
     * @return list<string>
     */
    private static function ids(int $count): array
    {
        return array_map(fn (int $number) => TestIds::of($number), range(1, $count));
    }
}
