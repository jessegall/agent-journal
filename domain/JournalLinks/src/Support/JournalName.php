<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Settings\InstallationName;
use Domain\JournalLinks\Data\Contract\JournalNameData;
use Illuminate\Container\Attributes\Scoped;

/**
 * What this journal calls itself to another one: the name in its settings, else the name of its address, or whose it is
 * while it has none.
 */
#[Scoped]
final readonly class JournalName
{
    public function __construct(
        private PublicAddress $address,
        private JournalOwners $owners,
        private InstallationName $installation,
    ) {}

    /**
     * The name as another journal gets it.
     */
    public function toContract(): JournalNameData
    {
        return JournalNameData::from(['name' => $this->value()]);
    }

    /**
     * The name.
     */
    public function value(): string
    {
        if ($this->installation->isGiven()) {
            return OutsideName::of($this->installation->value());
        }

        foreach ($this->address->host() as $host) {
            return OutsideName::of($host);
        }

        foreach ($this->owners->first() as $owner) {
            return OutsideName::of(__('journal-links.journal_name.owned', ['name' => $owner->name()]));
        }

        return __('journal-links.unnamed');
    }
}
