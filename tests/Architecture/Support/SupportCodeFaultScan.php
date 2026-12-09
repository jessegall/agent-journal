<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureTester;

/**
 * What breaks the rule that Support holds only reusable code others use: an interface outside the Contracts folder of
 * the class it lets tests swap, a class implementing a project contract other than such a swap point, a class of an
 * acting kind, an exception away from the class that throws it, and a trait that only one subject uses.
 */
final readonly class SupportCodeFaultScan
{
    /**
     * The folders and name endings of the kinds of class that act: they listen, read, decide, handle or run.
     */
    private const string ACTING_FOLDER = '#/(Listeners|Repositories|Queries|Policies|Observers|Commands|Jobs|States|Events|Models|Controllers|Pages)/#';

    private const string ACTING_NAME = '/(Listener|Repository|Query|Policy|Observer|Handler|Job|Controller|Command)$/';

    /**
     * @param  string  $supportFolder  the Support folder judged
     * @param  string  $supportNamespace  its namespace, such as App\Support
     * @param  list<string>  $projectFolders  every folder whose code may use Support, to find who uses its traits
     * @param  list<string>  $projectNamespaces  the namespace roots of the project's own contracts
     * @return list<string>
     */
    public static function in(
        string $supportFolder,
        string $supportNamespace,
        array $projectFolders,
        array $projectNamespaces,
    ): array {
        $faults = [];
        $traitSubjects = self::subjectsUsingTraits($projectFolders, $supportNamespace, $projectNamespaces);

        foreach (ArchitectureTester::findingsInFolders(TypeShapeScan::class, [$supportFolder]) as $path => $shapes) {
            $relative = substr($path, strlen($supportFolder));

            foreach ($shapes as $shape) {
                $fault = self::faultOf($shape, $relative, $supportNamespace, $projectNamespaces, $traitSubjects);

                if ($fault !== null) {
                    $faults[] = "{$shape['type']}: {$fault}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * @param  array{type: string, kind: string, extends: list<string>, implements: list<string>, traits: list<string>}  $shape
     * @param  list<string>  $projectNamespaces
     * @param  array<string, array<string, true>>  $traitSubjects
     */
    private static function faultOf(
        array $shape,
        string $relative,
        string $supportNamespace,
        array $projectNamespaces,
        array $traitSubjects,
    ): string|null {
        $short = substr((string) strrchr('\\'.$shape['type'], '\\'), 1);

        return match (true) {
            $shape['kind'] === 'interface' && ! self::isSwapPoint($shape['type'], $supportNamespace) => 'an interface lives in the Contracts folder of the Support class it lets tests swap, or in its subject',
            $shape['kind'] === 'class' && ! str_contains($relative, '/Exceptions/')
                && self::implementsProjectContract($shape, $supportNamespace, $projectNamespaces) => 'it implements a project contract, so it is a part of that contract\'s subject, away from Support',
            preg_match(self::ACTING_FOLDER, $relative) === 1 || preg_match(self::ACTING_NAME, $short) === 1 => 'it acts (listens, reads, decides, handles or runs), so it belongs to the subject it acts for',
            $shape['kind'] === 'class' && str_contains($relative, '/Exceptions/') && ! self::isBesideItsSource($relative) => 'an exception lives in an Exceptions folder beside the class that throws it',
            $shape['kind'] === 'trait' && count($traitSubjects[$shape['type']] ?? []) === 1 => 'a trait only '.array_key_first($traitSubjects[$shape['type']]).' uses belongs in that subject',
            default => null,
        };
    }

    /**
     * Whether the interface sits in the Contracts folder of a class in Support, such as App\Support\Time\Contracts.
     */
    private static function isSwapPoint(string $type, string $supportNamespace): bool
    {
        return preg_match('/^'.preg_quote($supportNamespace, '/').'\\\\[A-Z][A-Za-z]+\\\\Contracts\\\\[A-Z][A-Za-z]+$/', $type) === 1;
    }

    /**
     * @param  array{type: string, kind: string, extends: list<string>, implements: list<string>, traits: list<string>}  $shape
     * @param  list<string>  $projectNamespaces
     */
    private static function implementsProjectContract(array $shape, string $supportNamespace, array $projectNamespaces): bool
    {
        foreach ($shape['implements'] as $contract) {
            $isProject = array_any($projectNamespaces, fn (string $root) => str_starts_with($contract, $root.'\\'));

            if ($isProject && ! self::isSwapPoint($contract, $supportNamespace)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether an Exceptions folder sits beside the class's folder, or at the root of Support for its unrelated classes.
     */
    private static function isBesideItsSource(string $relative): bool
    {
        return preg_match('#^/([A-Z][A-Za-z]+/)?Exceptions/[A-Z][A-Za-z]+\.php$#', $relative) === 1;
    }

    /**
     * For each trait of Support, the subjects outside Support whose classes use it.
     *
     * @param  list<string>  $projectFolders
     * @param  list<string>  $projectNamespaces
     * @return array<string, array<string, true>>
     */
    private static function subjectsUsingTraits(array $projectFolders, string $supportNamespace, array $projectNamespaces): array
    {
        $subjects = [];

        foreach (ArchitectureTester::findingsInFolders(TypeShapeScan::class, $projectFolders) as $shapes) {
            foreach ($shapes as $shape) {
                if (str_starts_with($shape['type'], $supportNamespace.'\\')) {
                    continue;
                }

                foreach ($shape['traits'] as $trait) {
                    if (str_starts_with($trait, $supportNamespace.'\\')) {
                        $subjects[$trait][self::subjectOf($shape['type'], $projectNamespaces)] = true;
                    }
                }
            }
        }

        return $subjects;
    }

    /**
     * The subject a type belongs to: the part of its namespace after the project root it sits under, so App\Tasks\...
     * is App\Tasks and Domain\Tasks\... is Domain\Tasks.
     *
     * @param  list<string>  $projectNamespaces
     */
    private static function subjectOf(string $type, array $projectNamespaces): string
    {
        foreach ($projectNamespaces as $root) {
            if (str_starts_with($type, $root.'\\')) {
                return $root.'\\'.explode('\\', substr($type, strlen($root) + 1))[0];
            }
        }

        return $type;
    }
}
