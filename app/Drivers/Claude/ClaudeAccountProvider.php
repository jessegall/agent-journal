<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Attributes\KeyedByName;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\ProviderFiles;
use App\Engine\Drivers\Accounts\Providers\ProviderModels;
use App\Engine\Drivers\Accounts\Providers\ProviderSignIn;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Claude's login: claude setup-token, whose authorize address gives a code to paste back and which prints the token
 * the login is written from.
 */
final readonly class ClaudeAccountProvider extends AccountProvider
{
    /**
     * The value Claude accounts are stored under.
     */
    public const string KEY = 'claude';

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
        return 'https://claude.ai/install.sh';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function label(): string
    {
        return __('core.drivers.claude.account.label');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mark(): DriverMarkData
    {
        return DriverMarkData::inBrandColours($this->label(), '/images/drivers/claude-code.svg');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function drivers(): array
    {
        return [
            StreamJsonDriver::class,
            PrintDriver::class,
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
            'Bash' => __('core.drivers.claude.account.tool_labels.bash'),
            'Read' => __('core.drivers.claude.account.tool_labels.read'),
            'Edit' => __('core.drivers.claude.account.tool_labels.edit'),
            'MultiEdit' => __('core.drivers.claude.account.tool_labels.multi_edit'),
            'Write' => __('core.drivers.claude.account.tool_labels.write'),
            'Grep' => __('core.drivers.claude.account.tool_labels.grep'),
            'Glob' => __('core.drivers.claude.account.tool_labels.glob'),
            'WebFetch' => __('core.drivers.claude.account.tool_labels.web_fetch'),
            'WebSearch' => __('core.drivers.claude.account.tool_labels.web_search'),
            'Task' => __('core.drivers.claude.account.tool_labels.started_agent'),
            'Agent' => __('core.drivers.claude.account.tool_labels.agent'),
            'SendMessage' => __('core.drivers.claude.account.tool_labels.send_message'),
            'ToolSearch' => __('core.drivers.claude.account.tool_labels.tool_search'),
            'AskUserQuestion' => __('core.drivers.claude.account.tool_labels.ask_user_question'),
            'ExitPlanMode' => __('core.drivers.claude.account.tool_labels.exit_plan_mode'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toolsWithPublicDetail(): array
    {
        return ['WebSearch', 'WebFetch', 'SendMessage'];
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
        return StreamJsonDriver::class;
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
        return new ClaudeSignIn();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function files(): ProviderFiles
    {
        return new ClaudeFiles($this->key());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function models(): ProviderModels
    {
        return new ClaudeModels($this->key());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function skipPermissionsFlag(): Option
    {
        return Some::create('--dangerously-skip-permissions');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withoutWebFlag(): string
    {
        return ClaudeArgumentBuilder::WITHOUT_WEB;
    }
}
