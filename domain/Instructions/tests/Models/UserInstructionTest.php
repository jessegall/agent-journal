<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Models;

use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UserInstruction::class)]
final class UserInstructionTest extends EngineTestCase
{
    use SeedsInstructions;

    #[WritesRecords('Rules of an older version, from before they were instructions.')]
    public function test_each_rule_goes_on_as_an_instruction_and_all_that_names_it_follows(): void
    {
        $writer = $this->actor()->actorId();
        $before = $this->instruction();

        $this->migration()->down();

        $active = $this->rule($writer, 2, 'active');
        $proposed = $this->rule($writer, 3, 'proposed');
        $refused = $this->rule($writer, 5, 'refused');

        $body = "As rule:{$active} says.";

        DB::statement("select setval('rules_number_seq', 6, true)");

        DB::table('user_instructions')->where('id', $before->id)->update(['body' => $body]);

        DB::table('record_links')->insert([
            'id' => self::newId(),
            'actor_id' => $writer,
            'source_type' => 'rule',
            'source_id' => $active,
            'target_type' => 'task',
            'target_id' => self::newId(),
        ]);

        // The versions of an instruction got their time of change after this migration.
        Schema::dropColumns('user_instruction_revisions', 'updated_at');

        $this->migration()->up();

        $moved = DB::table('user_instructions')->whereIn('id', [$active, $proposed, $refused])
            ->orderBy('number')
            ->get(['id', 'number', 'status', 'body', 'text_actor_id', 'created_at']);

        $this->assertSame([$active, $proposed, $refused], $moved->pluck('id')->all());
        $this->assertSame([2, 3, 5], $moved->pluck('number')->all());
        $this->assertSame(['active', 'proposed', 'refused'], $moved->pluck('status')->all());
        $this->assertSame([$writer], $moved->pluck('text_actor_id')->unique()->values()->all());
        $this->assertStringStartsWith('2026-12-20', $moved[0]->created_at);
        $this->assertSame(3, DB::table('user_instruction_revisions')->whereIn('user_instruction_id', $moved->pluck('id'))->count());

        $kept = DB::table('user_instructions')->find($before->id);

        $this->assertSame([7, 'active'], [$kept->number, $kept->status]);
        $this->assertSame(str_replace('rule:', 'instruction:', $body), $kept->body);
        $this->assertSame('instruction', DB::table('record_links')->where('source_id', $active)->value('source_type'));
        $this->assertSame(8, DB::selectOne("select nextval('user_instructions_number_seq') as number")->number);
        $this->assertFalse(Schema::hasTable('rules'));
    }

    /**
     * A rule as the older version stored it; gives its id.
     */
    #[WritesRecords('Rules of an older version, from before they were instructions.')]
    private function rule(string $writer, int $number, string $status): string
    {
        $id = self::newId();

        DB::table('rules')->insert([
            'id' => $id,
            'actor_id' => $writer,
            'number' => $number,
            'text' => "Rule {$number} holds.",
            'status' => $status,
            'created_at' => '2026-12-20 10:00:00+00',
            'updated_at' => '2026-12-21 10:00:00+00',
        ]);

        return $id;
    }

    /**
     * An id as the database holds it.
     */
    private static function newId(): string
    {
        return strtolower((string) Str::ulid());
    }

    /**
     * The migration that turns the rules into instructions.
     */
    private function migration(): Migration
    {
        return require dirname(__DIR__, 2).'/database/migrations/2027_01_27_120000_turn_rules_into_instructions.php';
    }
}
