<?php

declare(strict_types=1);

namespace App\Engine\Extensions;

use App\Engine\Extensions\Dto\InstalledExtension;
use App\Engine\Extensions\Fit\Dto\LeftOutPackage;
use App\Engine\Extensions\Fit\FitFile;

/**
 * Reads every extension left out as it does not fit, whether the journal installed it or Composer holds it.
 */
final readonly class LeftOutExtensionReader
{
    public function __construct(private ExtensionList $list, private FitFile $verdicts) {}

    /**
     * Those of Composer first, then those the journal installed.
     *
     * @return list<LeftOutPackage>
     */
    public function read(): array
    {
        $installed = [];

        foreach ($this->list->installed() as $extension) {
            array_push($installed, ...self::leftOutOf($extension));
        }

        return [...$this->verdicts->leftOutOfComposer(), ...$installed];
    }

    /**
     * The installed extension when it is left out; none when it fits.
     *
     * @param  InstalledExtension  $extension
     * @return list<LeftOutPackage>
     */
    private static function leftOutOf(InstalledExtension $extension): array
    {
        $found = [];

        foreach ($extension->leftOut as $missing) {
            $found[] = new LeftOutPackage($extension->package, $extension->commit, $missing);
        }

        return $found;
    }
}
