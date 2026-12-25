<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FolderFileIndex;

/**
 * Every concrete Eloquent model declared in a Models folder: of app and the domains, or under the roots given.
 */
final class ProjectModelList
{
    /**
     * @return list<class-string<Model>>
     */
    public static function all(): array
    {
        return self::in([app_path(), ...DomainFileReader::domainCode()]);
    }

    /**
     * @param  list<string>  $roots
     * @return list<class-string<Model>>
     */
    public static function in(array $roots): array
    {
        $models = [];

        foreach (self::filesIn($roots) as $file) {
            if (preg_match('/^namespace ([^;]+);/m', (string) file_get_contents($file), $namespace) !== 1) {
                continue;
            }

            $class = $namespace[1].'\\'.basename($file, '.php');

            if (Reflector::factory()->isSubclassOf($class, Model::class)
                && ! Reflector::of($class)->isAbstract()) {
                $models[] = $class;
            }
        }

        return $models;
    }

    /**
     * The files of every Models folder of the app and the domains.
     *
     * @return list<string>
     */
    public static function files(): array
    {
        return self::filesIn([app_path(), ...DomainFileReader::domainCode()]);
    }

    /**
     * @param  list<string>  $roots
     * @return list<string>
     */
    private static function filesIn(array $roots): array
    {
        return array_values(array_filter(FolderFileIndex::phpFilesIn($roots), str_contains(?, '/Models/')));
    }
}
