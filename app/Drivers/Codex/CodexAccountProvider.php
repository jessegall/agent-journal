<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\ProviderFiles;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Accounts\Providers\ProviderSignIn;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Codex's logins: a pasted API key, or its device login, which shows an address and a code to enter there.
 */
final readonly class CodexAccountProvider extends AccountProvider
{
    /**
     * The value Codex accounts are stored under.
     */
    public const string KEY = 'codex';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function installerAddress(): string
    {
        return 'https://chatgpt.com/codex/install.sh';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('core.drivers.codex.account.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        return DriverMarkData::inTextColour($this->label(), '/images/drivers/codex.svg');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function drivers(): array
    {
        return [
            AppServerDriver::class,
            ExecDriver::class,
            TerminalDriver::class,
            RelayDriver::class,
            NativeDriver::class,
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    #[KeyedByName('the name of the tool')]
    public function toolLabels(): array
    {
        return [
            'Bash' => __('core.drivers.codex.account.tool_labels.bash'),
            'shell' => __('core.drivers.codex.account.tool_labels.shell'),
            'exec_command' => __('core.drivers.codex.account.tool_labels.exec_command'),
            'apply_patch' => __('core.drivers.codex.account.tool_labels.apply_patch'),
            'spawn_agent' => __('core.drivers.codex.account.tool_labels.spawn_agent'),
            'web_search' => __('core.drivers.codex.account.tool_labels.web_search'),
            'webrun' => __('core.drivers.codex.account.tool_labels.web_search'),
            'collaborationsend_message' => __('core.drivers.codex.account.tool_labels.send_message'),
            'collaborationfollowup_task' => __('core.drivers.codex.account.tool_labels.send_message'),
            'collaborationspawn_agent' => __('core.drivers.codex.account.tool_labels.spawn_agent'),
            'collaborationwait_agent' => __('core.drivers.codex.account.tool_labels.wait_agent'),
            'collaborationinterrupt_agent' => __('core.drivers.codex.account.tool_labels.interrupt_agent'),
            'collaborationlist_agents' => __('core.drivers.codex.account.tool_labels.list_agents'),
            'clocksleep' => __('core.drivers.codex.account.tool_labels.sleep'),
            'clockcurr_time' => __('core.drivers.codex.account.tool_labels.current_time'),
            'view_image' => __('core.drivers.codex.account.tool_labels.view_image'),
            'request_user_input_async' => __('core.drivers.codex.account.tool_labels.ask_user'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolsWithPublicDetail(): array
    {
        return ['web_search', 'webrun', 'collaborationsend_message', 'collaborationfollowup_task'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hookProtocol(): string
    {
        return HookProtocol::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function agentDriver(): string
    {
        return AppServerDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function terminalDriver(): string
    {
        return TerminalDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function relayDriver(): string
    {
        return RelayDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nativeDriver(): string
    {
        return NativeDriver::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function signIn(): ProviderSignIn
    {
        return new CodexSignIn();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function files(): ProviderFiles
    {
        return new CodexFiles($this->key());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function models(): ProviderModels
    {
        return new CodexModels($this->key());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skipPermissionsFlag(): Option
    {
        return Some::create('--dangerously-bypass-approvals-and-sandbox');
    }

    /**
     * {@inheritDoc}
     *
     * The terminal writes it in the settings of the chat; only the command of an older journal still hands it to Codex.
     */
    #[Override]
    public function withoutWebFlag(): string
    {
        return '--config=web_search="disabled"';
    }

    /**
     * {@inheritDoc}
     *
     * The model writes a script around each tool, whose output Codex cuts in the middle unless the script requests
     * more.
     */
    #[Override]
    public function longOutputWords(): Option
    {
        return new Some(__('core.drivers.codex.account.long_output'));
    }

    /**
     * {@inheritDoc}
     *
     * It reads with its shell in a sandbox that only reads.
     */
    #[Override]
    public function toolsRefusedWithoutTerminal(): array
    {
        return [ToolType::Write];
    }
}
