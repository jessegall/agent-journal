<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Projects\Resolvers\GithubAccountResolver;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use App\Projects\Data\RepositoryAccountData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that starts a project from a GitHub repository: the owner connects GitHub if needed, picks a repository and
 * the journal clones it into a new project.
 */
#[TypeScript]
final class RepositoryPage extends PageObject
{
    public const string COMPONENT = 'setups/Repository';

    public string $title;

    public string $line;

    public string $cloneLabel;

    public string $backChoice;

    public string $backLabel;

    public string $commandChoice;

    #[Resolver(GithubAccountResolver::class)]
    public RepositoryAccountData $githubAccount;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
    ) {
        $this->title = 'Start from a GitHub repository';
        $this->line = 'Pick a repository and the journal clones it into a new project for your agents.';
        $this->cloneLabel = 'Clone repository';
        $this->backChoice = 'back';
        $this->backLabel = 'Back';
        $this->commandChoice = 'cli';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title;
    }

    protected function liveProps(): array
    {
        return [
            'cursor',
            'githubAccount',
        ];
    }
}
