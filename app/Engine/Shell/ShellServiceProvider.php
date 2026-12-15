<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Classifying\Contracts;
use App\Engine\Shell\Classifying\Data\ClassificationRuleSetData;
use App\Engine\Shell\Classifying\LearnedShapeClassifier;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Binds the shell line classifier: the classification rules the journal ships, read once, and the classifier that uses them.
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
        $this->app->singleton(ClassificationRuleSetData::class, $this->programRules(...));

        $this->app->bind(Contracts\CommandClassifier::class, LearnedShapeClassifier::class);
    }

    /**
     * The classification rules in the JSON file.
     */
    private function programRules(): ClassificationRuleSetData
    {
        $path = resource_path(self::PROGRAM_RULES);
        $file = $this->app->make(Filesystem::class)->json($path);

        return ClassificationRuleSetData::from($file);
    }
}
