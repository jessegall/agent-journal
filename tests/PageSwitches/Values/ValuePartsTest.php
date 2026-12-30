<?php

declare(strict_types=1);

namespace Tests\PageSwitches\Values;

use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ValueParts::class)]
final class ValuePartsTest extends EngineTestCase
{
    public function test_a_chat_in_one_value_is_a_title_its_cards_and_texts_that_come_once(): void
    {
        $parts = $this->partsOf([
            'the chat gets another name' => self::chat(title: 'Two'),
            'a card is closed' => self::chat(title: 'Two', state: 'closed'),
        ]);

        $parts->compareWithOther(ValueChange::between(self::chat(), self::chat('Other', 'open', 'other')));

        $this->assertSame([
            [['cards[]'], ['a card is closed'], false],
            [['title'], ['the chat gets another name'], false],
            [['texts'], [], true],
        ], $this->shown($parts));

        $this->assertGreaterThan(400, $parts->mostUnchangedBytes());
    }

    public function test_a_value_whose_fields_change_together_is_one(): void
    {
        $parts = new ValueParts();

        $parts->add('a run starts', ValueChange::between(
            [
                'line' => 'Idle',
                'mark' => 'grey',
            ],
            [
                'line' => 'Working',
                'mark' => 'blue',
            ],
        ));

        $this->assertSame([[['line', 'mark'], ['a run starts'], false]], $this->shown($parts));
        $this->assertSame(0, $parts->mostUnchangedBytes());
    }

    public function test_an_item_that_changed_comes_whole_and_of_the_other_items_only_their_digest(): void
    {
        $before = [self::row('a', 'open'), self::row('b', 'open')];
        $change = ValueChange::between($before, [self::row('a', 'open'), self::row('b', 'done')]);

        $this->assertSame(['[]' => strlen('"done"')], $change->changed);
        $this->assertSame(25, $change->bytesUnchanged());
    }

    public function test_parts_that_never_change_together_are_several_values_however_small(): void
    {
        $value = [
            'title' => 'One',
            'count' => 1,
        ];

        $parts = new ValueParts();

        $parts->add('it gets another title', ValueChange::between($value, [
            'title' => 'Two',
            'count' => 1,
        ]));

        $this->assertFalse($parts->isSeveral(200));

        $parts->add('one more is made', ValueChange::between($value, [
            'title' => 'One',
            'count' => 2,
        ]));

        $this->assertTrue($parts->isSeveral(200));
    }

    public function test_parts_that_two_pages_fill_in_differently_are_not_separate(): void
    {
        $parts = new ValueParts();

        $parts->add('a note is made', ValueChange::between(['items' => []], ['items' => [self::row('a', 'open')]]));
        $parts->add('a task is made', ValueChange::between(['groups' => []], ['groups' => [self::row('b', 'open')]]));

        $this->assertFalse($parts->isSeveral(200));
    }

    public function test_parts_that_change_together_now_and_then_stay_one_while_little_comes_for_nothing(): void
    {
        $parts = new ValueParts();

        $idle = [
            'line' => 'Idle',
            'mark' => 1,
        ];

        $parts->add('a run starts', ValueChange::between($idle, [
            'line' => 'Busy',
            'mark' => 2,
        ]));

        $parts->add('a tool is used', ValueChange::between($idle, [
            'line' => 'Edits',
            'mark' => 1,
        ]));

        $this->assertFalse($parts->isSeveral(200));
        $this->assertTrue($parts->isSeveral(0));
    }

    public function test_the_first_item_of_a_list_changes_the_same_part_as_the_next(): void
    {
        $empty = ['comments' => null];

        $one = ['comments' => [
            'rows' => [self::row('a', 'open')],
            'href' => '/comments',
        ]];

        $parts = new ValueParts();

        $parts->add('a comment is written', ValueChange::between($empty, $one));

        $parts->add('it is resolved', ValueChange::between($one, [
            'comments' => [
                'rows' => [self::row('a', 'done')],
                'href' => '/comments',
            ],
        ]));

        $this->assertSame([
            [['comments.rows[]'], ['a comment is written', 'it is resolved'], false],
            [['comments.href'], ['a comment is written'], false],
        ], $this->shown($parts));
    }

    public function test_an_item_with_much_beside_what_changed_is_too_big(): void
    {
        $menu = ['groups' => str_repeat('x', 1500)];

        $before = [[
            ...self::row('a', 'open'),
            'menu' => $menu,
        ]];

        $parts = new ValueParts();

        $parts->add('a row is done', ValueChange::between($before, [[
            ...self::row('a', 'done'),
            'menu' => $menu,
        ]]));

        $this->assertStringContainsString('too much of it stays the same', $parts->describe('Page.rows', 200));
        $this->assertTrue($parts->isSeveral(200));
    }

    public function test_counts_by_name_are_one_part_whatever_names_they_have(): void
    {
        $change = ValueChange::between(
            [
                'counts' => ['open' => 1],
                'title' => 'One',
            ],
            [
                'counts' => [
                    'open' => 1,
                    'done' => 1,
                ],
                'title' => 'One',
            ],
        );

        $this->assertSame(['counts'], array_keys($change->changed));
    }

    /**
     * The parts found after each of these happened, one after the other.
     *
     * @param  array<string, array<string, mixed>>  $happenings  the value after each
     * @return ValueParts
     */
    private function partsOf(array $happenings): ValueParts
    {
        $parts = new ValueParts();
        $before = self::chat();

        foreach ($happenings as $happening => $after) {
            $parts->add($happening, ValueChange::between($before, $after));

            $before = $after;
        }

        return $parts;
    }

    /**
     * @param  ValueParts  $parts
     * @return list<array{list<string>, list<string>, bool}>
     */
    private function shown(ValueParts $parts): array
    {
        return array_map(
            static fn (ValuePart $part): array => [$part->names, $part->happenings, $part->isSameForAll],
            $parts->parts(),
        );
    }

    /**
     * An item of a list.
     *
     * @param  string  $id
     * @param  string  $state
     * @return array<string, string>
     */
    private static function row(string $id, string $state): array
    {
        return [
            'id' => $id,
            'state' => $state,
            'text' => str_repeat('x', 100),
        ];
    }

    /**
     * A chat as one value: its title, its cards and the texts around them.
     *
     * @param  string  $title
     * @param  string  $state  of its second card
     * @param  string  $card  the id of its first card
     * @return array<string, mixed>
     */
    private static function chat(string $title = 'One', string $state = 'open', string $card = 'first'): array
    {
        return [
            'title' => $title,
            'cards' => [
                [
                    'id' => $card,
                    'state' => 'open',
                ],
                [
                    'id' => 'second',
                    'state' => $state,
                ],
            ],
            'texts' => [
                'empty' => 'Nothing here yet',
                'placeholder' => str_repeat('Write a message ', 25),
            ],
        ];
    }
}
