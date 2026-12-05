<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\AwaitedAttemptResolver;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use App\Projects\Data\ProjectExportAttemptData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects a folder of the owner's machine: a one-time command to run there, and the wait for the folder
 * it reports, which the page then confirms.
 */
#[TypeScript]
final class LocalCommandPage extends PageObject
{
    public const string COMPONENT = 'setups/LocalCommand';

    public string $title;

    public string $line;

    /**
     * @var list<string>
     */
    public array $instructions;

    public string $issueLabel;

    public string $waitingLine;

    public string $connectingLine;

    public string $expiredLine;

    public string $backChoice;

    public string $repositoryChoice;

    public string $repositoryLabel;

    public string $backLabel;

    #[Resolver(AwaitedAttemptResolver::class)]
    public ProjectExportAttemptData|Optional $awaitedAttempt;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
    ) {
        $this->title = 'Use your local project';

        $this->line = 'Your agents work in the project on your machine, with your own Claude Code or Codex, while the '
            .'journal drives them.';

        $this->instructions = [
            'Open a terminal in your project folder.',
            'Copy the command below and run it there.',
            'Come back here: the journal connects the folder as soon as your machine reports it.',
        ];

        $this->issueLabel = 'Show the command';
        $this->waitingLine = 'Waiting for your machine to report the folder';
        $this->connectingLine = 'Connecting the folder your machine reported';
        $this->expiredLine = 'This command has expired. Show a new one to try again.';
        $this->backChoice = 'back';
        $this->repositoryChoice = 'repository';
        $this->repositoryLabel = 'Start from a GitHub repository instead';
        $this->backLabel = 'Back';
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
            'awaitedAttempt',
        ];
    }
}
