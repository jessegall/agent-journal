<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Commands\NoteUnreachableRepository\NoteUnreachableRepositoryCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteNewestVersionCommand::class)]
final class NoteNewestVersionCommandTest extends EngineTestCase
{
    use LooksAtInstalledExtensions;

    public function test_a_later_answer_takes_the_place_of_a_failed_one(): void
    {
        [$extension] = $this->installed(['box-labels']);
        $this->dispatch(new NoteUnreachableRepositoryCommand($extension->id, true));

        $this->dispatch(new NoteNewestVersionCommand($extension->id, str_repeat('b', 40), 'bbbbbbb'));

        $found = $extension->fresh();

        $this->assertSame('bbbbbbb', $found->newest_version->get());
        $this->assertFalse($found->newest_unreachable);
    }
}
