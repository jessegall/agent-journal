<?php

declare(strict_types=1);

namespace App\Fixtures;

/**
 * Core collects the note exporters by a tag, and keeps a tag of its own.
 */
final class NoteServiceProvider
{
    public const string EXPORTERS = 'notes.exporters';

    public function boot(): void
    {
        $this->app->tagged(self::EXPORTERS);
        $this->app->tagged('notes.printers');
        $this->app->tag([NotePrinter::class], 'notes.core-only');
    }
}
