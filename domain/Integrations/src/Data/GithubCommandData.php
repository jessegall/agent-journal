<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Integrations\Models\IntegrationAccount;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The step that connects GitHub by a command run where the GitHub CLI is signed in, in the setup and in the add project
 * dialog: the command, when it stops working, and the step's texts.
 */
#[TypeScript]
final class GithubCommandData extends JournalData
{
    #[Computed]
    public string $continueLabel {
        get => __('integrations.pages.setups.github_command.continue_label');
    }

    #[Computed]
    public string $commandLine {
        get => __('integrations.pages.setups.github_command.command_line');
    }

    #[Computed]
    public string $copyLabel {
        get => __('integrations.pages.setups.github_command.copy_label');
    }

    #[Computed]
    public string $copiedLabel {
        get => __('integrations.pages.setups.github_command.copied_label');
    }

    #[Computed]
    public string $waitingLabel {
        get => __('integrations.pages.setups.github_command.waiting_label');
    }

    #[Computed]
    public string $expiresLabel {
        get => __('integrations.pages.setups.github_command.expires_label');
    }

    /**
     * @param  Option<string>  $command  the command that sends the GitHub CLI's token to the journal; none once it is spent
     * @param  string  $expiresAt  when the command stops working, as an ISO 8601 time
     */
    public function __construct(
        public readonly Option $command,
        public readonly string $expiresAt,
    ) {}

    /**
     * The command that connects the account.
     */
    public static function fromIntegrationAccount(IntegrationAccount $account): self
    {
        $expiresAt = $account->code_expires_at->toIso8601String();

        return new self($account->connect_command, $expiresAt);
    }

    /**
     * The step's title.
     */
    public static function title(): string
    {
        return __('integrations.pages.setups.github_command.title');
    }

    /**
     * The line under the step's title.
     */
    public static function line(): string
    {
        return __('integrations.pages.setups.github_command.line');
    }
}
