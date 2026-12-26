<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Segments\ShellSegmentTokenValidator;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Binds what reads shell lines through the program in Rust, and the reader and the writer of the kept shell segments.
 */
final class ShellServiceProvider extends ServiceProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(): void
    {
        $this->app->bind(Contracts\KnownCommandReader::class, Lines\KnownCommandReader::class);
        $this->app->bind(Contracts\LineWrapper::class, Lines\LineWrapper::class);
        $this->app->bind(Contracts\SegmentShape::class, Lines\SegmentShape::class);
        $this->app->bind(Contracts\ShellLineReader::class, Lines\ShellLineReader::class);
        $this->app->bind(Contracts\ShellSegmentReader::class, ShellSegmentCache::class);
        $this->app->bind(Contracts\ShellSegmentWriter::class, ShellSegmentCache::class);
        $this->app->bind(Contracts\SegmentOwnerReader::class, ShellSegmentTokenValidator::class);
    }
}
