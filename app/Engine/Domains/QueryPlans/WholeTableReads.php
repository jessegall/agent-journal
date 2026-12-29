<?php

declare(strict_types=1);

namespace App\Engine\Domains\QueryPlans;

use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Composer\Autoload\ClassLoader;
use Illuminate\Support\Str;
use ReflectionClass;

/**
 * Reads from the class of a file which tables its queries may read whole.
 */
final class WholeTableReads
{
    /**
     * What the class of each file says, read once for each process.
     *
     * @var array<string, Option<ReadsWholeTable>>
     */
    private static array $reasonsByFile = [];

    /**
     * Whether the queries of the file, given from the root of the journal, may read the table whole.
     */
    public static function allows(string $file, string $table): bool
    {
        self::$reasonsByFile[$file] ??= self::reasonOf($file);

        return self::$reasonsByFile[$file]->filter(static fn (ReadsWholeTable $reads): bool => $reads->holdsFor($table))
            ->isDefined();
    }

    /**
     * The reason on the class the file holds.
     *
     * @param  string  $file
     * @return Option<ReadsWholeTable>
     */
    private static function reasonOf(string $file): Option
    {
        foreach (self::classOf($file) as $class) {
            foreach (new ReflectionClass($class)->getAttributes(ReadsWholeTable::class) as $attribute) {
                return new Some($attribute->newInstance());
            }
        }

        return new None();
    }

    /**
     * The class Composer loads from the file.
     *
     * @param  string  $file
     * @return Option<class-string>
     */
    private static function classOf(string $file): Option
    {
        $path = dirname(__DIR__, 4).'/'.$file;

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            foreach ($loader->getPrefixesPsr4() as $namespace => $folders) {
                foreach ($folders as $written) {
                    $folder = self::withoutSteps($written).'/';

                    if (! Str::startsWith($path, $folder)) {
                        continue;
                    }

                    $name = Str::of($path)->after($folder)->beforeLast('.php')->replace('/', '\\');
                    $class = $namespace.$name;

                    if (class_exists($class) || trait_exists($class)) {
                        return new Some($class);
                    }
                }
            }
        }

        return new None();
    }

    /**
     * The folder without the steps back that Composer writes in it.
     */
    private static function withoutSteps(string $folder): string
    {
        $kept = [];

        foreach (explode('/', $folder) as $part) {
            if ($part === '..') {
                array_pop($kept);

                continue;
            }

            $kept[] = $part;
        }

        return implode('/', $kept);
    }
}
