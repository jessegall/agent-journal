<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Artifacts\Commands\PublishArtifact\PublishArtifactCommand;
use Domain\Artifacts\Commands\RestoreArtifactVersion\RestoreArtifactVersionCommand;
use Domain\Artifacts\Commands\RemoveArtifactFiles\RemoveArtifactFilesCommand;
use Domain\Artifacts\Data\SentFileData;
use Domain\Artifacts\Data\TextEditData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Events\ArtifactPublished;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Tests\Support\PublishesArtifacts;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(PublishArtifactCommand::class)]
final class PublishArtifactTest extends EngineTestCase
{
    use PublishesArtifacts;
    use SeedsAccounts;
    use SeedsInbox;

    private const array SCREEN = [
        'path' => 'screens/home.html',
        'text' => '<h1>Orders</h1>',
    ];

    #[WritesRecords('more matching screens than a test can publish in time')]
    public function test_many_versions_reuse_every_screen_with_the_query_limit_on(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $this->publish($agent, $id, 0, [$this->index('home'), self::SCREEN]);
        $screen = ArtifactScreen::query()->firstOrFail();
        $rows = [];

        for ($number = 0; $number < 540; $number++) {
            $rows[] = [...$screen->getAttributes(), 'id' => (string) Str::ulid(), 'name' => "copy{$number}"];
        }

        foreach (array_chunk($rows, 200) as $part) {
            ArtifactScreen::query()->insert($part);
        }

        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));
        $this->publish($agent, $id, 1, []);
        $this->asActor($agent, fn () => $this->dispatch(new RestoreArtifactVersionCommand($id, 2, 2)));
        $artifact = Artifact::query()->findOrFail($id);
        $this->assertCount(1, $artifact->versionNumbered(3)->get()->screens());
        $this->assertSame(1, count($this->containers));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
        Storage::fake('uploads');
    }

    public function test_the_one_who_publishes_second_is_told_who_and_which_files_and_leaves_no_version(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            self::SCREEN,
            [
                'path' => 'style.css',
                'text' => 'h1 {}',
            ],
        ]);

        $this->publish($agent, $id, 1, [[
            'path' => 'screens/home.html',
            'text' => '<h1>Deliveries</h1>',
        ]]);

        $refusal = ArtifactRefused::changedMeanwhile($agent->name(), 2, ['screens/home.html']);

        try {
            $this->publish($agent, $id, 1, [[
                'path' => 'style.css',
                'text' => 'h1 { margin: 0 }',
            ]]);

            $this->fail('The second publish on a version was not refused.');
        } catch (ArtifactRefused $refused) {
            $this->assertSame($refusal->getMessage(), $refused->getMessage());
        }

        $this->assertSame(2, Artifact::query()->findOrFail($id)->version);
        $this->assertSame(2, Artifact::query()->findOrFail($id)->versions()->count());
        $this->assertSame('h1 {}', $this->contentsOf($id, 2)['style.css']);
    }

    public function test_a_version_reads_the_same_after_ten_more_of_them_and_each_word_changed_takes_one_file(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $files = [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => '<h1>Orders 0</h1>',
            ],
            [
                'path' => 'style.css',
                'text' => 'h1 {}',
            ],
        ];

        $this->recordEvents();

        $this->publish($agent, $id, 0, $files);

        $first = $this->contentsOf($id, 1);

        foreach (range(1, 10) as $round) {
            $edit = TextEditData::new('Orders '.($round - 1).'<', "Orders {$round}<");

            $this->publish($agent, $id, $round, [[
                'path' => 'screens/home.html',
                'edits' => [$edit],
            ]]);
        }

        $this->assertSame($first, $this->contentsOf($id, 1));
        $this->assertSame('<h1>Orders 10</h1>', $this->contentsOf($id, 11)['screens/home.html']);
        $this->assertSame(13, $this->filesOnDisk());
        $this->assertRaised(ArtifactPublished::class);
    }

    public function test_a_removed_name_goes_and_the_others_stay(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            self::SCREEN,
            [
                'path' => 'style.css',
                'text' => 'h1 {}',
            ],
        ]);

        $this->publish($agent, $id, 1, [], ['style.css']);

        $this->assertSame(['artifact.json', 'screens/home.html'], array_keys($this->contentsOf($id, 2)));
    }

    public function test_what_an_artifact_does_not_take_is_refused_and_nothing_of_it_stays(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            [
                'path' => 'screens/home.html',
                'text' => 'one one',
            ],
        ]);

        $edit = [TextEditData::new('one', 'two')];

        $refused = [
            [[self::SCREEN, self::SCREEN], ArtifactRefused::twice('screens/home.html')],
            [
                [[
                    'path' => 'screens/../x.html',
                    'text' => 'a',
                ]],
                ArtifactRefused::name('screens/../x.html'),
            ],
            [
                [[
                    'path' => '../style.css',
                    'text' => 'a',
                ]],
                ArtifactRefused::name('../style.css'),
            ],
            [
                [[
                    'path' => 'style.css',
                    'text' => 'a',
                    'edits' => $edit,
                ]],
                ArtifactRefused::oneContent('style.css'),
            ],
            [[['path' => 'style.css']], ArtifactRefused::oneContent('style.css')],
            [
                [[
                    'path' => 'screens/home.html',
                    'edits' => $edit,
                ]],
                ArtifactRefused::oldWords('screens/home.html', 2),
            ],
            [
                [[
                    'path' => 'fonts/a.woff2',
                    'text' => 'OTTO',
                ]],
                ArtifactRefused::font('fonts/a.woff2'),
            ],
            [
                [[
                    'path' => 'pictures/a.svg',
                    'text' => '<svg/>',
                ]],
                ArtifactRefused::picture('pictures/a.svg'),
            ],
            [
                [[
                    'path' => 'data/a.bin',
                    'text' => "\x89PNG\r\n",
                ]],
                ArtifactRefused::picture('data/a.bin'),
            ],
        ];

        foreach ($refused as [$files, $refusal]) {
            try {
                $this->publish($agent, $id, 1, $files);

                $this->fail("Not refused: {$refusal->getMessage()}");
            } catch (ArtifactRefused $found) {
                $this->assertSame($refusal->getMessage(), $found->getMessage());
            }
        }

        $this->assertSame(2, $this->filesOnDisk());
        $this->assertSame(2, ArtifactFile::query()->whereNotNull('name')->count());
    }

    public function test_a_font_that_begins_as_woff2_is_taken(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->publish($agent, $id, 0, [
            $this->index('home'),
            self::SCREEN,
            [
                'path' => 'fonts/a.woff2',
                'text' => 'wOF2 the rest',
            ],
        ]);

        $this->assertSame('wOF2 the rest', $this->contentsOf($id, 1)['fonts/a.woff2']);
    }

    public function test_an_upload_of_a_chat_the_agent_left_is_refused_also_when_it_leaves_before_the_version(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $inbox = $this->openInbox('Data', [$agent]);
        $data = CreateUploadData::new(UploadedFile::fake()->createWithContent('orders.csv', 'day,orders'));
        $upload = $this->asActor($agent, fn () => $this->dispatch(new CreateUploadCommand($inbox->id, $data)));

        $file = [
            'path' => 'data/orders.csv',
            'upload' => $upload->id,
        ];

        $artifact = Artifact::query()->findOrFail($id);

        $files = $this->stage($agent, $artifact, [SentFileData::new(...$file)]);

        $this->app->make(InboxesApi::class)->removeMember($inbox->id, $agent->actorId());

        $refusal = ArtifactRefused::uploadMissing('data/orders.csv')->getMessage();
        $command = new PublishArtifactCommand($id, 0, $files, [], 'Added the orders.', []);

        foreach ([
            fn () => $this->asActor($agent, fn () => $this->dispatch($command)),
            fn () => $this->publish($agent, $id, 0, [$file]),
        ] as $attempt) {
            try {
                $attempt();

                $this->fail('An upload of a chat the agent left was taken.');
            } catch (ArtifactRefused $refused) {
                $this->assertSame($refusal, $refused->getMessage());
            }
        }

        $this->assertSame(0, Artifact::query()->findOrFail($id)->version);
    }

    public function test_a_publish_attaches_the_file_it_reserved_and_not_another_with_the_same_bytes(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $inbox = $this->openInbox('Data', [$agent]);
        $data = CreateUploadData::new(UploadedFile::fake()->createWithContent('orders.csv', 'day,orders'));
        $upload = $this->asActor($agent, fn () => $this->dispatch(new CreateUploadCommand($inbox->id, $data)));
        $artifact = Artifact::query()->findOrFail($id);
        $path = 'data/orders.csv';

        [$ofChat] = $this->stage($agent, $artifact, [SentFileData::new(path: $path, upload: $upload->id)]);
        [$written] = $this->stage($agent, $artifact, [SentFileData::new(path: $path, text: 'day,orders')]);

        $command = new PublishArtifactCommand($id, 0, [$written], [], 'Added the orders.', []);

        $this->asActor($agent, fn () => $this->dispatch($command));

        $published = Artifact::query()->findOrFail($id);
        $attached = ArtifactFile::query()->findOrFail($written->fileId);

        $this->assertTrue($attached->version_id->isDefined());
        $this->assertTrue($attached->upload_id->isEmpty());
        $this->assertFalse($published->holds_chat_file);
        $this->assertTrue(ArtifactFile::query()->findOrFail($ofChat->fileId)->version_id->isEmpty());
    }

    public function test_a_removed_reservation_fails_even_when_another_holds_the_same_bytes(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $artifact = Artifact::query()->findOrFail($id);
        $file = SentFileData::new(path: 'data/orders.csv', text: 'day,orders');

        [$removed] = $this->stage($agent, $artifact, [$file]);

        $this->stage($agent, $artifact, [$file]);
        $this->dispatch(new RemoveArtifactFilesCommand([$removed->fileId]));

        $this->expectExceptionMessage(ArtifactRefused::expired('data/orders.csv')->getMessage());

        $command = new PublishArtifactCommand($id, 0, [$removed], [], 'Added the orders.', []);

        $this->asActor($agent, fn () => $this->dispatch($command));
    }

    public function test_one_agent_takes_a_fifth_of_the_room_and_no_more(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $this->dispatch(new UpdateSettingCommand(ArtifactFile::ROOM_SETTING, 1));

        try {
            $big = [
                'path' => 'data/big.txt',
                'text' => str_repeat('a', 220_000),
            ];

            $this->publish($agent, $id, 0, [$this->index('home'), self::SCREEN, $big]);

            $this->fail('A file beyond the share of one agent was taken.');
        } catch (ArtifactRefused $refused) {
            $this->assertSame(ArtifactRefused::actorRoomFull(1)->getMessage(), $refused->getMessage());
        }

        $this->assertSame(0, ArtifactFile::query()->count());
        $this->assertSame(0, $this->filesOnDisk());
    }

    public function test_a_file_that_no_longer_fits_the_room_is_refused(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $other = $this->agentActor();
        $otherId = $this->artifactOf($other)->id;
        $big = str_repeat('a', 1_100_000);

        $this->dispatch(new UpdateSettingCommand(ArtifactFile::ROOM_SETTING, 10));

        $large = [
            'path' => 'data/big.txt',
            'text' => $big,
        ];

        $this->publish($agent, $id, 0, [$this->index('home'), self::SCREEN, $large]);

        $this->dispatch(new UpdateSettingCommand(ArtifactFile::ROOM_SETTING, 1));

        $held = ArtifactFile::query()->count();

        $this->expectExceptionObject(ArtifactRefused::roomFull(1));

        try {
            $small = [
                'path' => 'data/a.txt',
                'text' => 'b',
            ];

            $this->publish($other, $otherId, 0, [$this->index('home'), self::SCREEN, $small]);
        } finally {
            $this->assertSame($held, ArtifactFile::query()->count());
        }
    }

    public function test_a_refused_publish_keeps_no_room(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $large = [
            'path' => 'data/big.txt',
            'text' => str_repeat('a', 1000),
        ];

        foreach ([[[$large], 0], [[$this->index('home'), self::SCREEN, $large], 3]] as [$files, $basedOn]) {
            try {
                $this->publish($agent, $id, $basedOn, $files);

                $this->fail('The publish was not refused.');
            } catch (ArtifactRefused) {
                $this->assertSame(0, ArtifactFile::query()->count());
                $this->assertSame(0, $this->filesOnDisk());
            }
        }
    }

    public function test_each_artifact_keeps_its_newest_versions(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $other = $this->artifactOf($agent)->id;

        $this->dispatch(new UpdateSettingCommand(ArtifactVersion::KEPT_EACH, 2));

        $this->publish($agent, $other, 0, [$this->index('home'), self::SCREEN]);

        foreach ([0, 1, 2] as $basedOn) {
            $this->publish($agent, $id, $basedOn, [$this->index('home'), self::SCREEN]);
        }

        $numbersOf = static fn (string $artifactId): array => Artifact::query()->findOrFail($artifactId)->versions()
            ->orderBy('number')->pluck('number')->all();

        $this->assertSame([2, 3], $numbersOf($id));
        $this->assertSame([1], $numbersOf($other));
    }

    public function test_a_publish_is_one_transaction(): void
    {
        [$agent, $id] = $this->agentWithArtifact();
        $artifact = Artifact::query()->findOrFail($id);

        $files = $this->stage($agent, $artifact, [SentFileData::new(...self::SCREEN)]);

        $transactions = 0;

        Event::listen(static function (TransactionBeginning $beginning) use (&$transactions): void {
            $transactions++;
        });

        $this->asActor($agent, fn () => $this->dispatch(new PublishArtifactCommand($id, 0, $files, [], 'First.', [])));

        $this->assertSame(1, $transactions);
    }

    public function test_an_index_that_names_no_screen_it_holds_is_refused(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $named = static fn (string $screens): array => [
            'path' => 'artifact.json',
            'text' => '{"rows":[{"screens":['.$screens.']}]}',
        ];

        $home = '{"name":"home"}';

        $refused = [
            [[self::SCREEN], ArtifactRefused::index()],
            [[$named(''), self::SCREEN], ArtifactRefused::index()],
            [
                [
                    [
                        'path' => 'artifact.json',
                        'text' => 'no json',
                    ],
                    self::SCREEN,
                ],
                ArtifactRefused::index(),
            ],
            [[$named('{"name":"home","size":"tablet"}'), self::SCREEN], ArtifactRefused::screenSize('home')],
            [[$named('{"name":"home","size":[10,0]}'), self::SCREEN], ArtifactRefused::screenSize('home')],
            [[$named($home.',{"name":"other"}'), self::SCREEN], ArtifactRefused::screenMissing('other')],
            [[$named($home.','.$home), self::SCREEN], ArtifactRefused::screenTwice('home')],
            [
                [
                    $named($home),
                    [
                        'path' => 'screens/home.html',
                        'text' => '<a href="screen:gone">Go</a>',
                    ],
                ],
                ArtifactRefused::linkToNoScreen('screens/home.html', 'gone', ['home']),
            ],
            [
                [
                    $named($home),
                    [
                        'path' => 'screens/home.html',
                        'text' => '<a href="artifact:01arz3ndektsv4rrffq69g5fav">Go</a>',
                    ],
                ],
                ArtifactRefused::linkToNoArtifact('screens/home.html', '01arz3ndektsv4rrffq69g5fav'),
            ],
        ];

        foreach ($refused as [$files, $refusal]) {
            try {
                $this->publish($agent, $id, 0, $files);

                $this->fail("Not refused: {$refusal->getMessage()}");
            } catch (ArtifactRefused $found) {
                $this->assertSame($refusal->getMessage(), $found->getMessage());
            }
        }

        $this->assertSame(0, ArtifactScreen::query()->count());
    }

    public function test_a_call_and_an_index_hold_only_so_much(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $index = static fn (array $rows): array => [
            'path' => 'artifact.json',
            'text' => json_encode(['rows' => $rows], JSON_THROW_ON_ERROR),
        ];

        $row = ['screens' => [['name' => 'home']]];

        $edits = array_fill(0, 201, [
            'old' => 'a',
            'new' => 'b',
        ]);

        $sentEdits = array_map(static fn (array $edit): TextEditData => TextEditData::new(...$edit), $edits);

        $refused = [
            [
                [[
                    'path' => 'style.css',
                    'edits' => $sentEdits,
                ]],
                ArtifactRefused::tooManyEdits('style.css', 200),
            ],
            [[$index([$row, ['title' => str_repeat('a', 262_144)]])], ArtifactRefused::indexTooLarge(262_144)],
            [[$index(array_fill(0, 201, $row))], ArtifactRefused::tooManyRows(200)],
            [[$index([['note' => str_repeat('a', 401)] + $row])], ArtifactRefused::noteTooLong(400)],
        ];

        foreach ($refused as [$files, $refusal]) {
            try {
                $this->publish($agent, $id, 0, [...$files, self::SCREEN]);

                $this->fail("Not refused: {$refusal->getMessage()}");
            } catch (ArtifactRefused $found) {
                $this->assertSame($refusal->getMessage(), $found->getMessage());
            }
        }
    }

    public function test_a_report_holds_one_screen(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $id = $this->artifactOf($agent, type: ArtifactType::Report)->id;

        $this->expectExceptionObject(ArtifactRefused::reportScreens());

        $this->publish($agent, $id, 0, [$this->index('a', 'b'), self::SCREEN]);
    }

    public function test_each_screen_of_a_version_gets_a_row_and_one_made_before_is_taken_over(): void
    {
        [$agent, $id] = $this->agentWithArtifact();

        $about = [
            'path' => 'screens/about.html',
            'text' => '<h1>About</h1>',
        ];

        $this->publish($agent, $id, 0, [$this->index('home', 'about'), self::SCREEN, $about]);

        $this->assertCount(1, $this->containers);

        $this->publish($agent, $id, 1, [[
            'path' => 'data/notes.txt',
            'text' => 'nothing of a screen',
        ]]);

        $this->assertCount(1, $this->containers);

        $screens = ArtifactScreen::query()->orderBy('version_id')->orderBy('position')->get();

        $this->assertCount(4, $screens);
        $this->assertSame(['home', 'about', 'home', 'about'], $screens->pluck('name')->all());
        $this->assertSame([ScreenState::Shown], $screens->pluck('state')->unique()->values()->all());
        $this->assertSame($screens[0]->file_digest->get(), $screens[2]->file_digest->get());
    }

    /**
     * An agent with an artifact of its own.
     *
     * @return array{Actor, string}
     */
    private function agentWithArtifact(): array
    {
        $this->actor();

        $agent = $this->agentActor();

        return [$agent, $this->artifactOf($agent)->id];
    }
}
