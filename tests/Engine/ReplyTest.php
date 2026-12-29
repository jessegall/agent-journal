<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\DisposableAgents\Reply;
use App\Engine\Drivers\Exceptions\ReplyPropertyUnsupported;
use Tests\Drivers\AskedQuestion;
use Tests\Drivers\NamedReply;
use Tests\Drivers\NestingReply;
use Tests\Drivers\QuestionsReply;
use Tests\Drivers\UntypedListReply;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(Reply::class)]
final class ReplyTest extends EngineTestCase
{
    public function test_the_properties_make_the_schema(): void
    {
        $schema = NamedReply::schema();

        $this->assertSame(['name'], $schema['required']);
        $this->assertFalse($schema['additionalProperties']);
        $this->assertSame(60, $schema['properties']['name']['maxLength']);
    }

    public function test_values_that_break_the_rules_give_no_reply(): void
    {
        $this->assertTrue(NamedReply::ofValues(['name' => str_repeat('a', 61)])->isEmpty());
        $this->assertTrue(NamedReply::ofValues(['name' => ''])->isEmpty());
        $this->assertTrue(NamedReply::ofValues([])->isEmpty());
        $this->assertSame('Invoices', NamedReply::ofValues(['name' => 'Invoices'])->get()->name);
    }

    public function test_lists_make_the_schema(): void
    {
        $properties = QuestionsReply::schema()['properties'];
        $question = $properties['questions']['items'];

        $this->assertArrayNotHasKey('minLength', $properties['about']);
        $this->assertEquals(['type' => 'string', 'minLength' => 1, 'pattern' => '\S'], $properties['points']['items']);
        $this->assertSame(3, $properties['questions']['maxItems']);
        $this->assertSame(['text', 'takesSeveral', 'choices'], $question['required']);
        $this->assertFalse($question['additionalProperties']);
        $this->assertSame(2, $question['properties']['choices']['minItems']);
        $this->assertSame(5, $question['properties']['choices']['maxItems']);
    }

    public function test_a_reply_holds_lists_of_texts_and_of_classes(): void
    {
        $reply = QuestionsReply::ofValues($this->answered())->get();
        $empty = QuestionsReply::ofValues(['about' => '', 'points' => [], 'questions' => []]);

        $this->assertInstanceOf(AskedQuestion::class, $reply->questions[0]);
        $this->assertSame('', $reply->questions[0]->choices[0]->meaning);
        $this->assertSame(['Due dates'], $reply->points);
        $this->assertTrue($empty->isDefined());
    }

    public function test_one_wrong_value_gives_no_reply(): void
    {
        $choice = ['label' => 'Yes', 'meaning' => ''];
        $wrong = [
            ['points' => ['Due dates', ' ']],
            ['points' => ['first' => 'Due dates']],
            ['points' => [7]],
            ['questions' => array_fill(0, 4, $this->question([$choice, $choice]))],
            ['questions' => [$this->question([$choice])]],
            ['questions' => [$this->question([$choice, ['label' => '', 'meaning' => '']])]],
            ['questions' => [$this->question([$choice, $choice + ['extra' => 'word']])]],
            ['questions' => [['text' => str_repeat('a', 41)] + $this->question([$choice, $choice])]],
        ];

        foreach ($wrong as $values) {
            $this->assertTrue(QuestionsReply::ofValues($values + $this->answered())->isEmpty());
        }
    }

    public function test_a_list_without_a_type_is_refused(): void
    {
        $this->expectException(ReplyPropertyUnsupported::class);

        UntypedListReply::schema();
    }

    public function test_lists_inside_each_other_stop(): void
    {
        $this->expectException(ReplyPropertyUnsupported::class);

        NestingReply::schema();
    }

    /**
     * The values of a whole reply.
     *
     * @return array<string, mixed>
     */
    private function answered(): array
    {
        $choices = [['label' => 'Yes', 'meaning' => ''], ['label' => 'No', 'meaning' => 'Leave it']];

        return ['about' => 'Invoices', 'points' => ['Due dates'], 'questions' => [$this->question($choices)]];
    }

    /**
     * The values of one question with the choices.
     *
     * @param  list<array<string, string>>  $choices
     * @return array<string, mixed>
     */
    private function question(array $choices): array
    {
        return ['text' => 'Send reminders?', 'takesSeveral' => false, 'choices' => $choices];
    }
}
