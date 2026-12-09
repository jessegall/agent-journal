<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;
use Throwable;

/**
 * An exception class lives in an Exceptions folder of its domain or core area.
 */
final class ExceptionLocation
{
    /**
     * The exception classes under these folders whose own folder is not an Exceptions folder.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function misplacedIn(array $folders): array
    {
        $paths = array_values(
            array_filter(DomainFileReader::in($folders), fn (string $path) => basename(dirname($path)) !== 'Exceptions'),
        );
        $misplacedExceptions = array_values(
            array_filter(
                ArchitectureTester::findings(ClassesDeclared::class, $paths),
                fn (string $name) => Reflector::find($name)
                    ->filter(fn (Reflector $type) => $type->isSubclassOf(Throwable::class))
                    ->isDefined(),
            ),
        );
        sort($misplacedExceptions);

        return $misplacedExceptions;
    }
}
