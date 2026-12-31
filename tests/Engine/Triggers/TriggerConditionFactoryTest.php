<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Triggers\Data\BeforeCommandConditionData;
use App\Engine\Triggers\Data\MessageWordConditionData;
use App\Engine\Triggers\Data\UnavailableConditionData;
use App\Engine\Triggers\Enums\MessageSender;
use App\Engine\Triggers\TriggerConditionFactory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TriggerConditionFactory::class)]
final class TriggerConditionFactoryTest extends EngineTestCase
{
    public function test_a_row_becomes_the_typed_condition_of_its_trigger_and_is_saved_as_it_was(): void
    {
        $row = [
            'key' => 'message.word',
            'words' => ['interview'],
            'senders' => ['outside'],
            'features' => ['reply'],
        ];

        $condition = $this->factory()->checkedRow($row, $this->actor());

        $this->assertInstanceOf(MessageWordConditionData::class, $condition);
        $this->assertSame(['interview'], $condition->words);
        $this->assertTrue($condition->takes(MessageSender::Outside));

        $saved = json_decode($condition->toJson(), true, flags: JSON_THROW_ON_ERROR);

        $this->assertEquals($row, $saved);
        $this->assertJsonStringEqualsJsonString($condition->toJson(), $this->factory()->saved($saved)->toJson());
    }

    public function test_what_may_be_left_out_is_none(): void
    {
        $condition = $this->factory()->checkedRow([
            'key' => 'command.before',
            'program' => 'git',
        ], $this->actor());

        $this->assertInstanceOf(BeforeCommandConditionData::class, $condition);
        $this->assertSame([], $condition->arguments);
        $this->assertTrue($condition->option->isEmpty());
    }

    public function test_a_saved_row_of_a_trigger_nobody_gives_is_kept_as_it_was(): void
    {
        $row = [
            'key' => 'gone.trigger',
            'account' => 'work',
        ];

        $condition = $this->factory()->saved($row);

        $this->assertInstanceOf(UnavailableConditionData::class, $condition);
        $this->assertSame($row, $condition->toArray());
    }

    /**
     * @param  array<string, mixed>  $row
     */
    #[DataProvider('unfit')]
    public function test_a_new_row_that_does_not_fit_is_refused(array $row): void
    {
        $this->expectException(ValidationException::class);

        $this->factory()->checkedRow($row, $this->actor());
    }

    public function test_a_list_holds_at_most_thirty_two_rows(): void
    {
        $this->factory()->assertNotTooMany(32);

        $this->expectException(ValidationException::class);

        $this->factory()->assertNotTooMany(33);
    }

    /**
     * Rows a user may not save.
     *
     * @return array<string, array{array<string, mixed>}>
     */
    public static function unfit(): array
    {
        $word = [
            'key' => 'message.word',
            'words' => ['interview'],
        ];

        return [
            'an unknown trigger' => [['key' => 'gone.trigger']],
            'a field it has not' => [[
                ...$word,
                'folder' => 'src',
            ]],
            'no words' => [[
                'key' => 'message.word',
                'words' => [],
            ]],
            'a phrase of six words' => [[
                'key' => 'message.word',
                'words' => ['one two three four five six'],
            ]],
            'a phrase without words' => [[
                'key' => 'message.word',
                'words' => ['!?'],
            ]],
            'an unknown sender' => [[
                ...$word,
                'senders' => ['robot'],
            ]],
            'a pattern for a tool' => [[
                'key' => 'tool.before',
                'tool' => 'tasks_*',
            ]],
            'a line break in a phrase' => [[
                'key' => 'message.word',
                'words' => ["two\nlines"],
            ]],
            'a line break in a program' => [[
                'key' => 'command.before',
                'program' => "git\npush",
            ]],
            'a control character in an argument' => [[
                'key' => 'command.before',
                'program' => 'git',
                'arguments' => ["a\x07"],
            ]],
            'a line separator in a value' => [[
                'key' => 'command.before',
                'program' => 'git',
                'value' => "a\u{2028}b",
            ]],
            'a control character in an ending' => [[
                'key' => 'file.before',
                'endings' => ["v\x07ue"],
            ]],
        ];
    }

    /**
     * The factory of the running journal.
     */
    private function factory(): TriggerConditionFactory
    {
        return $this->app->make(TriggerConditionFactory::class);
    }
}
