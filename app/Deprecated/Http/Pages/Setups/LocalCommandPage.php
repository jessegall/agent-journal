<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Setups;

use App\Deprecated\Http\Attributes\DataResolver;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Layouts\Setups\SetupStepPageLayout;
use App\Deprecated\Http\Pages\Setups\Data\SetupActionData;
use App\Deprecated\Http\Pages\Setups\Resolvers\AwaitedAttemptDataResolver;
use App\Deprecated\Installation\Contracts\AppContext;
use App\Deprecated\Projects\Data\ProjectExportAttemptData;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects a folder of the owner's machine: a one-time command to run there, and the wait for the folder
 * it reports, which the page then confirms. On a journal of that machine it is the Choose a folder step while the
 * system bridge is off, with a note on turning the bridge on.
 *
 * @deprecated
 */
#[TypeScript]
final class LocalCommandPage extends SetupStepPageLayout
{
    public const string COMPONENT = 'setups/LocalCommand';

    /**
     * @var ClosureLazy|list<string>
     */
    public ClosureLazy|array $instructions;

    public string $commandLabel;

    public string $issueLabel;

    public string $connectingLine;

    public string $expiredLine;

    /**
     * @var ClosureLazy|list<string>
     */
    public ClosureLazy|array $notes;

    #[DataResolver(AwaitedAttemptDataResolver::class, invalidatedBy: [PageData::Projects])]
    public LiveProp|ProjectExportAttemptData|null $awaitedAttempt;

    public function __construct(
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $installation,
    ) {
        $this->instructions = Lazy::closure(fn () => self::instructionsOn($installation));
        $this->commandLabel = self::commandLabelOn($installation);
        $this->notes = Lazy::closure(fn () => self::notesOn($installation));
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
        if ($this->installation->isHosted()) {
            return 'Local project';
        }

        return 'Choose a folder';
    }

    protected function line(): string
    {
        if ($this->installation->isHosted()) {
            return 'Runs on your machine. Nothing is copied.';
        }

        return 'Select the folder your project is in.';
    }

    protected function back(): SetupActionData
    {
        return new SetupActionData('Back', 'back');
    }

    protected function isWide(): bool
    {
        return $this->installation->isHosted();
    }

    /**
     * What connecting a project of the owner's machine means, which only a hosted journal lists.
     *
     * @return list<string>
     */
    private static function instructionsOn(AppContext $installation): array
    {
        if (! $installation->isHosted()) {
            return [];
        }

        return [
            "Agents run in your project's folder.",
            'They use your Claude Code or Codex login.',
            'Your machine must be on while they work.',
        ];
    }

    private static function commandLabelOn(AppContext $installation): string
    {
        if ($installation->isHosted()) {
            return "Run this in your project's folder:";
        }

        return "Run this command in your project's folder.";
    }

    /**
     * The note under the command on a journal of the owner's machine, where the system bridge could show the folders.
     *
     * @return list<string>
     */
    private static function notesOn(AppContext $installation): array
    {
        if ($installation->isHosted()) {
            return [];
        }

        return ['Turn on the system bridge in the installer to let the journal show your folders here.'];
    }
}
