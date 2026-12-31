<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderSettingData;
use Closure;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The switch for starting agents, with the settings that only count while it is on and those that stand apart.
 */
#[TypeScript]
final class AgentSwitchesData extends JournalData
{
    /**
     * @param  ReaderSettingData  $starting
     * @param  list<ReaderSettingData>  $whileStarting
     * @param  bool  $isStarting  whether the agent may start agents now
     * @param  list<ReaderSettingData>  $apart
     */
    public function __construct(
        public readonly ReaderSettingData $starting,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $whileStarting,
        public readonly bool $isStarting,
        #[DataCollectionOf(ReaderSettingData::class)]
        public readonly array $apart = [],
    ) {}

    /**
     * The switches with every setting as the limit gives it, without those it leaves no choice while starting.
     *
     * @param  Closure(ReaderSettingData): ReaderSettingData  $limit
     * @return self
     */
    public function limitedBy(Closure $limit): self
    {
        return clone ($this, [
            'starting' => $limit($this->starting),
            'whileStarting' => ReaderSettingData::withChoices(array_map($limit, $this->whileStarting)),
            'apart' => array_map($limit, $this->apart),
        ]);
    }
}
