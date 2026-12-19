<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Integrations\Commands\RenewConnectCode\RenewConnectCodeCommand;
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

    #[Computed]
    public string $endedTitle {
        get => __('integrations.pages.setups.github_command.ended_title');
    }

    #[Computed]
    public string $endedText {
        get => __('integrations.pages.setups.github_command.ended_text');
    }

    /**
     * @param  Option<string>  $command  the command that sends the GitHub CLI's token to the journal; none once it is spent
     * @param  string  $expiresAt  when the command stops working, as an ISO 8601 time
     * @param  PageActionData  $renewal  gives a new command once this one ran out
     */
    public function __construct(
        public readonly Option $command,
        public readonly string $expiresAt,
        public readonly PageActionData $renewal,
    ) {}

    /**
     * The command that connects the account.
     */
    public static function fromIntegrationAccount(IntegrationAccount $account): self
    {
        $expiresAt = $account->code_expires_at->toIso8601String();

        $label = __('integrations.pages.setups.github_command.renew_label');
        $renewal = PageActionData::ofCommand($label, RenewConnectCodeCommand::class, $account->id);

        return new self($account->connect_command, $expiresAt, $renewal);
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
