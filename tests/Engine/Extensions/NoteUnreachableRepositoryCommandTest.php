<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Commands\NoteUnreachableRepository\NoteUnreachableRepositoryCommand;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NoteUnreachableRepositoryCommand::class)]
final class NoteUnreachableRepositoryCommandTest extends EngineTestCase
{
    use LooksAtInstalledExtensions;

    public function test_a_failed_look_keeps_what_the_last_one_found(): void
    {
        [$extension] = $this->installed(['box-labels']);
        $this->dispatch(new NoteNewestVersionCommand($extension->id, str_repeat('b', 40), 'bbbbbbb'));

        $this->dispatch(new NoteUnreachableRepositoryCommand($extension->id, false));

        $found = $extension->fresh();

        $this->assertSame('bbbbbbb', $found->newest_version->get());
        $this->assertFalse($found->newest_unreachable);
    }
}
