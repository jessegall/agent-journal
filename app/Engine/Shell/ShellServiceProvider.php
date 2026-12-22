<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell;
use App\Engine\Shell\Classifying\Contracts;
use App\Engine\Shell\Classifying\Dto\ClassificationRuleSet;
use App\Engine\Shell\Classifying\LearnedShapeClassifier;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Engine\Shell\Segments\ShellSegmentTokenValidator;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Binds the shell line classifier with the classification rules the journal ships, read once, and the reader of the
 * kept shell segments.
 */
final class ShellServiceProvider extends ServiceProvider
{
    /**
     * The JSON file of the classification rules, under the resources folder.
     */
    private const string PROGRAM_RULES = 'shell/classification-rules.json';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(): void
    {
        $this->app->singleton(ClassificationRuleSet::class, $this->programRules(...));

        $this->app->bind(Contracts\CommandClassifier::class, LearnedShapeClassifier::class);
        $this->app->bind(Shell\Contracts\ShellSegmentReader::class, ShellSegmentCache::class);
        $this->app->bind(Shell\Contracts\ShellSegmentWriter::class, ShellSegmentCache::class);
        $this->app->bind(Shell\Contracts\SegmentOwnerReader::class, ShellSegmentTokenValidator::class);
    }

    /**
     * The classification rules in the JSON file.
     */
    private function programRules(): ClassificationRuleSet
    {
        $path = resource_path(self::PROGRAM_RULES);
        $file = $this->app->make(Filesystem::class)->json($path);

        return ClassificationRuleSet::from($file);
    }
}
