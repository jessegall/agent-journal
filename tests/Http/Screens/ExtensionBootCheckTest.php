<?php

declare(strict_types=1);

namespace Tests\Http\Screens;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Contracts\NavigationCountSource;
use App\Engine\Domains\Contracts\NavigationRowSource;
use App\Http\Screens\Console\ExtensionBootCheck;
use Domain\TestExtension\Http\NoteCounter;
use Domain\TestExtension\Http\NoteTitleSource;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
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

    /**
     * As the first try of a new image runs it: no setting names a database, and none answers.
     */
    public function test_a_journal_without_a_database_or_a_setting_for_one_passes(): void
    {
        $settings = [
            'APP_ENV' => 'production',
            'APP_KEY' => 'base64:'.base64_encode(Str::random(32)),
            'JOURNAL_WITHOUT_DATABASE' => 'yes',
            ...array_fill_keys(['DB_CONNECTION', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'], false),
        ];

        $check = Process::path(base_path())->env($settings)->run([PHP_BINARY, 'artisan', 'journal:check-extension']);

        $this->assertSame(0, $check->exitCode(), $check->output().$check->errorOutput());
    }

    public function test_rows_whose_page_with_all_of_them_is_missing_are_named(): void
    {
        $this->app->instance(NoteTitleSource::class, new class implements NavigationRowSource
        {
            #[Override]
            public function key(): string
            {
                return NoteTitleSource::KEY;
            }

            #[Override]
            public function rowsFor(Actor $viewer, int $offset = 0): array
            {
                return [];
            }

            #[Override]
            public function withChildren(Actor $viewer, array $rows): array
            {
                return $rows;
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
        $this->app->instance(NoteCounter::class, new class implements NavigationCountSource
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
