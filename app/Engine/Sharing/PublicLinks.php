<?php

declare(strict_types=1);

namespace App\Engine\Sharing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Sharing\Contracts\PublicAddressSource;
use App\Engine\Sharing\Dto\LinkAddress;

/**
 * Whether public links are on, and where they open. Every lease of shared pages asks here.
 */
final readonly class PublicLinks
{
    /**
     * The setting that has links open for anyone.
     */
    public const string ON_SETTING = 'sharing.public_links';

    public function __construct(private Journal $journal, private Settings $settings) {}

    /**
     * Whether public links are on.
     */
    public function areOn(): bool
    {
        return $this->settings->switchOf(self::ON_SETTING);
    }

    /**
     * The address links can be opened at now; none while they are off or there is no address.
     *
     * @return Option<LinkAddress>
     */
    public function address(): Option
    {
        if (! $this->areOn()) {
            return new None();
        }

        foreach ($this->journal->extensions()->implementing(PublicAddressSource::class)->make() as $source) {
            return $source->standing();
        }

        return new None();
    }
}
