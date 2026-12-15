<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Http;

use App\Engine\Records\RecordReference;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Http\Data\RecordReaderData;
use Domain\Projects\Models\Project;
use Domain\Terminals\Events\TerminalChatEvent;
use Domain\Terminals\Http\Extensions\ContinuationReaderExtension;

#[Tests(ContinuationReaderExtension::class)]
final class ContinuationReaderExtensionTest extends EngineTestCase
{
    public function test_a_project_reader_follows_the_terminal_chat_events_even_with_no_waiting_chat(): void
    {
        $extension = $this->app->make(ContinuationReaderExtension::class);
        $project = RecordReference::to(Project::class, '01JAAAAAAAAAAAAAAAAAAAAAAA');

        $this->assertSame([TerminalChatEvent::class], $extension->invalidatedBy($project));
    }

    public function test_the_reader_of_another_record_is_left_as_it_is(): void
    {
        $extension = $this->app->make(ContinuationReaderExtension::class);
        $other = RecordReference::fromText('task:01JAAAAAAAAAAAAAAAAAAAAAAA');
        $reader = RecordReaderData::titled('A task');

        $this->assertSame([], $extension->invalidatedBy($other));
        $this->assertSame($reader, $extension->addTo($reader, $other));
    }
}
