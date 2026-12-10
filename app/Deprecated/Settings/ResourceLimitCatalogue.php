<?php

declare(strict_types=1);

namespace App\Deprecated\Settings;

use App\Deprecated\Settings\Declarations\DecimalSetting;
use App\Deprecated\Settings\Declarations\IntegerSetting;
use App\Deprecated\Settings\Declarations\SettingGroup;
use App\Deprecated\Settings\Dtos\Decimal;

/**
 * @deprecated
 */
final readonly class ResourceLimitCatalogue
{
    public const int BYTES_PER_GIGABYTE = 1_000_000_000;

    public const string GROUP = 'resource_allocation';

    public DecimalSetting $agentCpu;

    public IntegerSetting $agentMemory;

    public DecimalSetting $journalCpu;

    public IntegerSetting $journalMemory;

    public SettingGroup $group;

    public function __construct()
    {
        $minimumCpu = Decimal::parse('1');

        $this->agentCpu = DecimalSetting::make(
            'agent_cpu',
            'CPU',
            Decimal::parse('2'),
            6,
            1,
            minimum: $minimumCpu,
            description: 'Cores one agent may use at most',
        );

        $this->agentMemory = IntegerSetting::make(
            'agent_memory',
            'Memory',
            4,
            minimum: 1,
            description: 'Memory one agent may use at most',
        );

        $this->journalCpu = DecimalSetting::make(
            'journal_cpu',
            'CPU',
            Decimal::parse('4'),
            6,
            1,
            minimum: $minimumCpu,
            description: 'Cores the app, database and queue share',
        );

        $this->journalMemory = IntegerSetting::make(
            'journal_memory',
            'Memory',
            8,
            minimum: 2,
            description: 'Memory the app, database and queue share',
        );

        $this->group = SettingGroup::make(
            self::GROUP,
            'Resource allocation',
            [$this->agentCpu, $this->agentMemory, $this->journalCpu, $this->journalMemory],
            'How much of this computer Docker may give the journal',
        );
    }

    public function isCpu(string $key): bool
    {
        return $key === $this->agentCpu->key() || $key === $this->journalCpu->key();
    }

    public function isMemory(string $key): bool
    {
        return $key === $this->agentMemory->key() || $key === $this->journalMemory->key();
    }

    public function isJournalLimit(string $key): bool
    {
        return $key === $this->journalCpu->key() || $key === $this->journalMemory->key();
    }
}
