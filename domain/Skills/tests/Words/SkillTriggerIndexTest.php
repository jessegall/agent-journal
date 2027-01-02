<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Words;

use App\Engine\Triggers\Dto\MessageFacts;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\SpokenWords;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\ShipsWordSkills;
use Domain\Skills\Words\SkillTriggerIndex;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillTriggerIndex::class)]
final class SkillTriggerIndexTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAccounts;
    use ShipsWordSkills;

    #[DataProvider('texts')]
    public function test_a_word_or_phrase_is_found_whole_with_its_plural(string $text, bool $isFound): void
    {
        $this->actor();

        $skill = $this->shipWords('memos', 'Voice memos', ['voice memo']);

        $this->assertSame($isFound ? [$skill->id] : [], $this->found($text));
    }

    /**
     * A text and whether it holds the phrase.
     *
     * @return array<string, array{string, bool}>
     */
    public static function texts(): array
    {
        return [
            'as written' => ['A Voice Memo.', true],
            'its plural' => ['two voice memos', true],
            'the words apart' => ['a memo of my voice', false],
            'inside a longer word' => ['voice memorandum', false],
            'the plural of the first word' => ['voices memo', false],
        ];
    }

    public function test_the_index_is_built_once_and_anew_after_a_skill_changed_with_no_query_per_message(): void
    {
        $this->actor();
        $first = $this->shipWords('skill-0', 'Skill 0', ['word0']);

        $this->found('word0');

        $oneSkill = $this->queriesOn('skills', fn () => $this->found('word0 and nothing else'));

        $this->seedWordSkills($first);
        $this->shipWords('skill-299', 'Skill 299', ['word299']);

        $build = $this->queriesOn('skills', fn () => $this->assertCount(2, $this->found('word1 word299')));
        $warm = $this->queriesOn('skills', fn () => $this->found('word1 word150 word299'));

        $this->assertSame([], $oneSkill);
        $this->assertCount(1, $build);
        $this->assertSame([], $warm);
    }

    /**
     * Fills the index with distinct published trigger rows between two real skill writes.
     */
    #[WritesRecords('Publishing hundreds of skills one by one exceeds the time budget for the index test.')]
    private function seedWordSkills(Skill $first): void
    {
        $published = $first->getRawOriginal();
        $number = DB::raw("nextval('skills_number_seq')");

        $rows = array_map(static fn (int $offset): array => [
            ...$published,
            'id' => strtolower((string) Str::ulid()),
            'number' => $number,
            'name' => "Skill {$offset}",
            'folder_name' => "skill-{$offset}",
            'shipped_key' => "skill-{$offset}",
            'triggers' => json_encode([['key' => 'message.word', 'words' => ["word{$offset}"]]], JSON_THROW_ON_ERROR),
        ], range(1, 298));

        DB::table('skills')->insert($rows);
    }

    public function test_the_triggers_of_an_agent_are_given_to_that_agent_alone(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        $rows = [
            [
                'key' => 'message.word',
                'words' => ['memo'],
            ],
            [
                'key' => 'tool.before',
                'tool' => 'tasks_create',
            ],
        ];

        $data = CreateSkillData::new('Voice memos', 'Read for memos.', 'Keep names.', triggers: $rows);
        $skill = $this->asActor($agent, fn () => $this->dispatch(new CreateSkillCommand($data)));
        $index = $this->app->make(SkillTriggerIndex::class);

        $this->assertSame([$skill->id], $this->found('a memo', $agent->actorId()));
        $this->assertSame([], $this->found('a memo', 'another'));
        $this->assertArrayHasKey($skill->id, $index->guardedFor($agent->actorId()));
        $this->assertArrayNotHasKey($skill->id, $index->guardedFor('another'));
    }

    public function test_a_deleted_skill_is_asked_for_no_more(): void
    {
        $this->actor();

        $skill = $this->shipWords('memos', 'Voice memos', ['memo']);

        $this->assertSame([$skill->id], $this->found('a memo'));

        $this->dispatch(new DeleteSkillCommand($skill->id));

        $this->assertSame([], $this->found('a memo'));
    }

    /**
     * The ids of the skills the text of a user asks for.
     *
     * @param  string  $text
     * @param  string  $actorId
     * @return list<string>
     */
    private function found(string $text, string $actorId = 'a'): array
    {
        $facts = new MessageFacts($actorId, SpokenWords::of($text), MessageSender::User);

        return array_keys($this->app->make(SkillTriggerIndex::class)->matching($facts->actorId, [$facts]));
    }
}
