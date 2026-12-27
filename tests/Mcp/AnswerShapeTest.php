<?php

declare(strict_types=1);

namespace Tests\Mcp;

use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ToolAnswers\AnswerChoices;
use Tests\Support\ToolAnswers\AnswerShape;

#[TestSubject(AnswerShape::class)]
final class AnswerShapeTest extends EngineTestCase
{
    public function test_a_field_that_is_absent_or_empty_in_one_answer_is_not_required(): void
    {
        $shape = self::shapeOf('{"id": 1, "title": "One", "note": "Two"}')->with(self::shapeOf('{"id": 2, "note": null}'));

        $this->assertSame(['id'], $shape->toArray()['required']);
        $this->assertSame(['id', 'title', 'note'], array_keys($shape->toArray()['properties']));
        $this->assertSame(['type' => 'string'], $shape->toArray()['properties']['note']);
    }

    public function test_a_shape_fits_an_answer_with_fewer_fields_only_when_those_may_be_missing(): void
    {
        $whole = self::shapeOf('{"id": 1, "title": "One"}');
        $short = self::shapeOf('{"id": 1}');

        $this->assertFalse($whole->fits($short));
        $this->assertTrue($whole->with($short)->fits($short));
        $this->assertFalse($short->fits($whole));
    }

    public function test_the_items_of_a_list_share_one_shape_and_an_empty_list_fits_it(): void
    {
        $shape = self::shapeOf('{"items": [{"id": 1}, {"id": 2, "title": "Two"}]}');

        $this->assertSame(['id'], $shape->toArray()['properties']['items']['items']['required']);
        $this->assertTrue($shape->fits(self::shapeOf('{"items": []}')));
    }

    public function test_an_answer_in_words_or_as_an_object_is_a_choice_between_both(): void
    {
        $shape = self::shapeOf('Done.')->with(self::shapeOf('{"id": 1}'));

        $this->assertSame(['object', 'string'], array_column($shape->toArray()['anyOf'], 'type'));
        $this->assertTrue($shape->fits(self::shapeOf('Not yet.')));
    }

    public function test_keys_that_are_no_names_are_no_fields(): void
    {
        $this->assertSame(['type' => 'object'], self::shapeOf('{"App\\\\Rule": 3}')->toArray());
    }

    /**
     * The shape of an answer with the text.
     */
    private static function shapeOf(string $text): AnswerShape
    {
        return AnswerShape::ofAnswer($text, new AnswerChoices());
    }
}
