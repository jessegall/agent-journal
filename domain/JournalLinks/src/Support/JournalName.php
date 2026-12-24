<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Actors\JournalOwners;
use App\Engine\Settings\Contracts\Settings;

/**
 * What this journal calls itself to another one: the name in its settings, else the name of its address, or whose it is
 * while it has none.
 */
final readonly class JournalName
{
    /**
     * The setting with the name.
     */
    public const string SETTING = 'journal_links.name';

    public function __construct(
        private PublicAddress $address,
        private JournalOwners $owners,
        private Settings $settings,
    ) {}

    /**
     * The name.
     */
    public function value(): string
    {
        $given = trim($this->settings->textOf(self::SETTING));

        if ($given !== '') {
            return OutsideName::of($given);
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
