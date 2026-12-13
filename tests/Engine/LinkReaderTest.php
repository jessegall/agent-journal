<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Records\LinkReader;
use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;

#[EngineTest(LinkReader::class)]
final class LinkReaderTest extends EngineTestCase
{
    private const string TASK_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    private const string DIFFERENT_TASK_ID = '01JCCCCCCCCCCCCCCCCCCCCCCC';

    private const string PLAN = 'plan:01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_a_record_has_the_links_at_either_end_and_none_of_a_different_record_of_its_type(): void
    {
        $this->actor();

        $this->dispatch(new CreateLinkCommand('task:'.self::TASK_ID, self::PLAN));
        $this->dispatch(new CreateLinkCommand('document:01JDDDDDDDDDDDDDDDDDDDDDDD', 'task:'.self::TASK_ID));

        $reader = $this->app->make(LinkReader::class);

        $this->assertCount(2, $reader->of(new RecordReference('task', self::TASK_ID)));
        $this->assertCount(0, $reader->of(new RecordReference('task', self::DIFFERENT_TASK_ID)));
    }
}
