<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * An interface lives in a Contracts folder of the domain, the domain part, the core area or the core that
 * uses it; the base event of an Events folder, the interface every event of the folder implements, lives beside them.
 */
final class InterfaceLocation
{
    /**
     * The interfaces under these folders that sit neither in a subject folder of a Contracts folder nor, in a domain,
     * in the Contracts folder itself: Core's contracts are grouped by subject, as app/Contracts/Agents.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function misplacedIn(array $folders): array
    {
        $paths = array_values(array_filter(DomainFileReader::in($folders), fn (string $path) => ! self::isPlaced($path)));
        $misplacedInterfaces = ArchitectureTester::findings(InterfacesDeclared::class, $paths);
        sort($misplacedInterfaces);

        return $misplacedInterfaces;
    }

    private static function isPlaced(string $path): bool
    {
        $folder = dirname($path);

        $isInContracts = basename(dirname($folder)) === 'Contracts';

        if ($isInContracts || self::isBaseEvent($path) || self::isSubjectRootContract($path)) {
            return true;
        }

        return basename($folder) === 'Contracts' && basename(dirname($folder)) !== 'app';
    }

    /**
     * An entity or a target in the root of its subject, such as app/Projects/ProjectEntity.php or ProjectTarget.php,
     * or the base Entity and CommandEntity of app and app/Bus.
     */
    private static function isSubjectRootContract(string $path): bool
    {
        return preg_match('/(Entity|Target)\.php$/', basename($path)) === 1
            && ! in_array(basename(dirname($path)), ['Contracts', 'Events', 'Models', 'Data', 'Dtos'], true);
    }

    /**
     * A file named as a group's base event, such as PlanEvent.php, in a domain's Events folder or a subject folder of
     * Core's.
     */
    private static function isBaseEvent(string $path): bool
    {
        $folder = dirname($path);

        return str_ends_with(basename($path), 'Event.php')
            && (basename($folder) === 'Events' || basename(dirname($folder)) === 'Events');
    }
}
