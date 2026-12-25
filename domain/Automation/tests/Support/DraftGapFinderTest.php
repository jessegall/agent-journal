<?php

declare(strict_types=1);

namespace Domain\Automation\Tests\Support;

use App\Engine\Records\RecordReference;
use Domain\Automation\Support\DraftDefinition;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Core\Inboxes\Models\Inbox;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(DraftGapFinder::class)]
final class DraftGapFinderTest extends EngineTestCase
{
    use MakesDrafts;

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $left
     */
    #[DataProvider('drafts')]
    public function test_it_names_every_field_that_is_left(array $fields, array $left): void
    {
        $this->travelTo('2027-02-01T09:00:00+01:00');

        $home = RecordReference::to(Inbox::class, '01chat');

        $this->assertSame($left, $this->app->make(DraftGapFinder::class)->in(new DraftDefinition($fields), $home));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function drafts(): iterable
    {
        $complete = self::completeFields();
        $message = ['action' => $complete['action']];
        $time = $complete['trigger'];

        yield 'nothing known' => [[], ['trigger.type', 'action.key']];

        yield 'complete' => [$complete, []];

        yield 'a message without words' => [
            [
                ...$complete,
                'action' => ['key' => 'chat.send_message'],
            ],
            ['action.input.text'],
        ];

        yield 'a time that is over' => [
            [
                ...$message,
                'trigger' => [
                    ...$time,
                    'localTime' => '2027-01-01T10:00',
                ],
            ],
            ['trigger.localTime'],
        ];

        yield 'no day chosen' => [
            [
                ...$message,
                'trigger' => [
                    ...$time,
                    'repeat' => ['type' => 'chosen_days'],
                ],
            ],
            ['trigger.repeat.days'],
        ];

        yield 'words without a letter' => [
            [
                ...$message,
                'trigger' => [
                    'type' => 'said',
                    'phrase' => '!!',
                ],
            ],
            ['trigger.phrase'],
        ];

        yield 'a check' => [
            [
                ...$message,
                'trigger' => [
                    'type' => 'check',
                    'command' => 'composer test',
                ],
            ],
            ['trigger.target'],
        ];

        yield 'a check of the address of an example' => [
            [
                ...$message,
                'trigger' => [
                    'type' => 'check',
                    'target' => 'project:01atlas',
                    'command' => 'curl -fsS https://site.example/health',
                ],
            ],
            ['trigger.command'],
        ];

        yield 'a check of an address that only looks like one' => [
            [
                ...$message,
                'trigger' => [
                    'type' => 'check',
                    'target' => 'project:01atlas',
                    'command' => 'curl -fsS https://site.example.com && cat notes.example',
                ],
            ],
            [],
        ];

        yield 'an event nobody supplies' => [
            [
                ...$message,
                'trigger' => [
                    'type' => 'event',
                    'key' => 'gone.event',
                ],
            ],
            ['trigger.key'],
        ];

        yield 'an action with fields of its own' => [
            [
                ...$complete,
                'action' => [
                    'key' => 'tasks.create',
                    'input' => ['title' => 'Look'],
                ],
            ],
            ['action.input.holder', 'action.input.project'],
        ];
    }
}
