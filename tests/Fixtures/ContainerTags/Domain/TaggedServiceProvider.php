<?php

declare(strict_types=1);

namespace Domain\HiddenProperties\Providers;

use App\Fixtures\NoteServiceProvider;

/**
 * A domain that hands core its classes through core's tags, and one tag it keeps to itself.
 */
final class TaggedServiceProvider
{
    public function register(): void
    {
        $this->app->tag([BookcaseExporter::class], NoteServiceProvider::EXPORTERS);
        $this->app->tag([BookcasePrinter::class], 'notes.printers');
        $this->app->tag([BookcaseLabel::class], 'shelves.labels');
        $this->app->tagged('shelves.labels');
    }
}
