<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use Illuminate\Contracts\Validation\ValidationRule;
use Spatie\LaravelData\Support\Validation\ValidationRule as DataValidationRule;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * A validation rule lives in its owner's Data\Validation\Rules folder and a validation attribute in its owner's
 * Data\Attributes\Rules folder: core's under App, a domain's under its own Domain\<Name>.
 */
final class RuleLocation
{
    private const string RULE_FOLDER = 'Data\\Validation\\Rules';

    private const string ATTRIBUTE_FOLDER = 'Data\\Attributes\\Rules';

    /**
     * Each rule or attribute under these folders that sits outside its folder, with the folder it belongs in.
     *
     * @param  list<string>  $folders
     * @param  list<string>  $owners  the namespaces that own a Data folder, such as App and Domain\Chat
     * @return list<string>
     */
    public static function misplacedIn(array $folders, array $owners): array
    {
        $classes = ArchitectureTester::findings(ClassesDeclared::class, DomainFileReader::in($folders));
        $misplaced = [];

        foreach ($classes as $class) {
            $folder = self::folderOf($class);

            if ($folder !== null && ! self::isInFolder($class, $folder, $owners)) {
                $misplaced[] = "{$class} belongs in its owner's {$folder} folder";
            }
        }

        sort($misplaced);

        return $misplaced;
    }

    /**
     * The folder a class belongs in when it is a rule or an attribute; none for any other class.
     */
    private static function folderOf(string $class): string|null
    {
        if (! Reflector::isExistingClass($class)) {
            return null;
        }

        return match (true) {
            Reflector::extendsType($class, ValidationRule::class) => self::RULE_FOLDER,
            Reflector::extendsType($class, DataValidationRule::class) => self::ATTRIBUTE_FOLDER,
            default => null,
        };
    }

    /**
     * @param  list<string>  $owners
     */
    private static function isInFolder(string $class, string $folder, array $owners): bool
    {
        $namespace = substr($class, 0, (int) strrpos($class, '\\'));

        return in_array($namespace, array_map(fn (string $owner) => "{$owner}\\{$folder}", $owners), true);
    }
}
