<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes\Providers;

use App\Deprecated\Records\Contracts\RecordSummaryRegistry as RecordSummaryRegistryContract;
use Illuminate\Support\ServiceProvider;
use Tests\Fixtures\Modules\Notes\Contracts\NoteResolver;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NoteRecordReader;
use Tests\Fixtures\Modules\Notes\Support\NoteSummaryProvider;

/**
 * Binds the module's reader and registers its note's summary, which a conversation docks; the module registers its
 * provider itself, as a package does.
 */
final class NotesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NoteResolver::class, NoteRecordReader::class);
    }

    public function boot(RecordSummaryRegistryContract $summaries): void
    {
        $summaries->register(Note::linkType(), NoteSummaryProvider::class);
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/pages.php');
    }
}
