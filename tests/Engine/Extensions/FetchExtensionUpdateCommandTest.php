<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\FetchExtensionUpdate\FetchExtensionUpdateCommand;
use App\Engine\Extensions\Commands\NoteNewestVersion\NoteNewestVersionCommand;
use App\Engine\Extensions\Exceptions\ExtensionInstallRefused;
use App\Engine\Extensions\Jobs\FetchExtension;
use App\Engine\Extensions\Jobs\NoteExtensionLookup;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FetchExtensionUpdateCommand::class)]
final class FetchExtensionUpdateCommandTest extends EngineTestCase
{
    use LooksAtInstalledExtensions;

    #[TestWith(['v1.2.0', 'v1.2.0'])]
    #[TestWith(['bbbbbbb', 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb'])]
    public function test_the_newer_tag_or_commit_is_fetched_from_where_it_was_installed(
        string $name,
        string $fetched,
    ): void {
        [$extension] = $this->installed(['box-labels']);
        $this->dispatch(new NoteNewestVersionCommand($extension->id, str_repeat('b', 40), $name));
        Queue::fake([FetchExtension::class, NoteExtensionLookup::class]);

        $this->dispatch(new FetchExtensionUpdateCommand($extension->id, 'press-1'));

        Queue::assertPushed(FetchExtension::class, static fn (FetchExtension $job): bool => (
            $job->link === 'https://github.com/acme/box-labels'
            && $job->version->getOrElse('') === $fetched
            && $job->asked->getOrElse('') === 'press-1'
            && $job->readsAs->isDefined()
        ));
    }

    public function test_one_with_nothing_newer_is_refused(): void
    {
        [$extension] = $this->installed(['box-labels']);
        $this->dispatch(new NoteNewestVersionCommand($extension->id, str_repeat('a', 40), '1.0.0'));

        $this->expectException(ExtensionInstallRefused::class);

        $this->dispatch(new FetchExtensionUpdateCommand($extension->id, 'press-1'));
    }
}
