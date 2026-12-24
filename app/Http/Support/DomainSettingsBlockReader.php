<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\DomainFolder;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\DomainSettingsBlock;

/**
 * Finds what a domain shows below its settings.
 */
final readonly class DomainSettingsBlockReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The block of the domain; none for a domain with only its settings, or one that is off.
     *
     * @param  Domain  $domain
     * @return Option<DomainSettingsBlock>
     */
    public function blockOf(Domain $domain): Option
    {
        $folder = DomainFolder::of($domain::class);
        $blocks = $this->journal->extensions()->implementing(DomainSettingsBlock::class)->make();

        $own = array_find(
            $blocks,
            static fn (DomainSettingsBlock $block): bool => DomainFolder::of($block::class) === $folder,
        );

        return Option::fromValue($own);
    }
}
