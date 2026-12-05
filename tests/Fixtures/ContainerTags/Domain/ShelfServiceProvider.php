<?php

declare(strict_types=1);

namespace Domain\Shelves\Providers;

use App\Fixtures\NoteServiceProvider;

/**
 * A domain that hands core its classes through core's tags, and one tag it keeps to itself.
 */
final class ShelfServiceProvider
{
    public function register(): void
    {
        $this->app->tag([ShelfExporter::class], NoteServiceProvider::EXPORTERS);
        $this->app->tag([ShelfPrinter::class], 'notes.printers');
        $this->app->tag([ShelfLabel::class], 'shelves.labels');
        $this->app->tagged('shelves.labels');
    }
}
