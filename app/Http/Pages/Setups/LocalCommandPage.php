<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\Setups\Data\SetupActionData;
use App\Http\Pages\Setups\Resolvers\AwaitedAttemptResolver;
use App\Projects\Data\ProjectExportAttemptData;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects a folder of the owner's machine: a one-time command to run there, and the wait for the folder
 * it reports, which the page then confirms.
 */
#[TypeScript]
final class LocalCommandPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/LocalCommand';

    /**
     * @var list<string>
     */
    public array $instructions;

    public string $commandLabel;

    public string $issueLabel;

    public string $connectingLine;

    public string $expiredLine;

    #[Resolver(AwaitedAttemptResolver::class)]
    public ProjectExportAttemptData|Optional $awaitedAttempt;

    public function __construct()
    {
        $this->instructions = [
            "Agents run in your project's folder.",
            'They use your Claude Code or Codex login.',
            'Your machine must be on while they work.',
        ];

        $this->commandLabel = "Run this in your project's folder:";
        $this->issueLabel = 'Show a new command';
        $this->connectingLine = 'Connecting the folder your machine reported';
        $this->expiredLine = 'This command has expired.';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Local project';
    }

    protected function line(): string
    {
        return 'Runs on your machine. Nothing is copied.';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back', 'back');
    }

    protected function isWide(): bool
    {
        return true;
    }

    protected function liveProps(): array
    {
        return [
            'cursor',
            'awaitedAttempt',
        ];
    }
}
