<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Extensions\Models\Extension;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\DomainSwitchData;

/**
 * Reads the switch of an extension.
 */
final readonly class ExtensionSwitchReader
{
    public function __construct(private DomainSwitchReader $switches) {}

    /**
     * The switch of an installed extension; none for one the journal does not run, such as one switched off from outside.
     *
     * @param  Extension  $extension
     * @return Option<DomainSwitchData>
     */
    public function of(Extension $extension): Option
    {
        $domains = $this->switches->domainsOfExtension($extension);

        if ($domains === []) {
            return new None();
        }

        return new Some($this->switches->ofExtension($extension, $domains));
    }
}
