<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use SensitiveParameter;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * All the connection service has to know, whole each time. The journal's key is there only when the service asks.
 */
final class ServiceStateData extends JournalData
{
    /**
     * @param  int  $revision
     * @param  ServiceDoorsData  $doors
     * @param  list<ServiceMachineData>  $machines
     * @param  list<ServiceLineData>  $lines
     * @param  Option<string>  $journalKey
     */
    public function __construct(
        public readonly int $revision,
        public readonly ServiceDoorsData $doors,
        public readonly array $machines,
        public readonly array $lines,
        #[MapOutputName('journal_key')]
        public readonly Option $journalKey = new None(),
    ) {}

    /**
     * The same state with the journal's key.
     */
    public function withJournalKey(#[SensitiveParameter] string $key): self
    {
        return new self($this->revision, $this->doors, $this->machines, $this->lines, new Some($key));
    }
}
