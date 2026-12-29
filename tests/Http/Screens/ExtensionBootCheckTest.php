<?php

declare(strict_types=1);

namespace Tests\Http\Screens;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Http\Screens\Console\ExtensionBootCheck;
use Domain\TestExtension\Http\NoteCountReader;
use Domain\TestExtension\Http\NoteTitleReader;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Artisan;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionBootCheck::class)]
final class ExtensionBootCheckTest extends EngineTestCase
{
    public function test_a_journal_whose_extensions_are_all_here_passes(): void
    {
        $this->assertSame(0, Artisan::call('journal:check-extension'), Artisan::output());
    }

    public function test_rows_whose_page_with_all_of_them_is_missing_are_named(): void
    {
        $this->app->instance(NoteTitleReader::class, new class implements NavigationRowSource
        {
            #[Override]
            public function key(): string
            {
                return NoteTitleReader::KEY;
            }

            #[Override]
            public function rowsFor(Actor $viewer): array
            {
                return [];
            }

            #[Override]
            public function listRoute(): string
            {
                return 'test-notes.gone';
            }
        });

        $this->assertSame(1, Artisan::call('journal:check-extension'));
        $this->assertStringContainsString('test-notes.gone', Artisan::output());
    }

    public function test_a_number_for_a_page_that_is_missing_is_named(): void
    {
        $this->app->instance(NoteCountReader::class, new class implements NavigationCountSource
        {
            #[Override]
            public function routes(): array
            {
                return ['test-notes.gone'];
            }

            #[Override]
            public function countsFor(Actor $viewer): array
            {
                return [];
            }
        });

        $this->assertSame(1, Artisan::call('journal:check-extension'));
        $this->assertStringContainsString('test-notes.gone', Artisan::output());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
