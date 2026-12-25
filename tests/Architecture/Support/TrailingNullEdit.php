<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Engine\Reflection\ReflectedParameter;
use App\Engine\Reflection\Reflector;
use Tests\Architecture\Validators\CodeStyle\TrailingNullScan;
use Tools\Refactoring\PHP\Support\SourceEdit;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Checks the cached call locations against current signatures so changes to a callee take effect on unchanged callers.
 *
 * @phpstan-import-type NullCall from TrailingNullScan
 * @phpstan-import-type NullFinding from TrailingNullScan
 */
final class TrailingNullEdit
{
    /**
     * @param  NullFinding  $finding
     */
    public static function editFor(array $finding): SourceEdit|null
    {
        $call = $finding['call'];

        if ($call === null) {
            return SourceEdit::between($finding['start'], $finding['end'], $finding['text']);
        }

        $parameters = self::parametersOf($call);
        $byName = [];

        foreach ($parameters as $parameter) {
            $byName[$parameter->name()] = $parameter;
        }

        $start = null;
        $end = $call['arguments'][0]['end'];

        foreach ($call['arguments'] as $argument) {
            $name = $argument['name'];
            $parameter = $name === null ? $parameters[$argument['position']] ?? null : $byName[$name] ?? null;

            if ($parameter === null || ! self::defaultsToNull($parameter)) {
                break;
            }

            $start = $argument['start'];

            if ($argument['position'] === 0) {
                $end = $call['end'];
            }
        }

        if ($start === null) {
            return null;
        }

        return SourceEdit::removing($start, $end);
    }

    /**
     * @param  NullCall  $call
     * @return list<ReflectedParameter>
     */
    private static function parametersOf(array $call): array
    {
        $className = $call['class'];
        $name = $call['method'];

        if ($className === null) {
            if (! function_exists($name)) {
                return [];
            }

            $function = $name(...);

            if (self::isProjectCode(Reflector::locationOf($function))) {
                return Reflector::closureSignature($function)->parameters;
            }

            return [];
        }

        if (! ParsedFile::isLoadable($className)) {
            return [];
        }

        $class = ParsedFile::reflectionOf($className);

        if (! $class->hasMethod($name)) {
            return [];
        }

        $method = $class->method($name);
        $exact = $call['exact'] || $class->isFinal() || $method->isFinal() || $method->isPrivate();

        if ($exact && self::isProjectCode($method->fileName()->getOrElse(''))) {
            return $method->parameters();
        }

        return [];
    }

    /**
     * @param  ReflectedParameter  $parameter
     * @return bool
     */
    private static function defaultsToNull(ReflectedParameter $parameter): bool
    {
        return $parameter->hasDefaultValue() && $parameter->defaultValue() === null;
    }

    /**
     * @param  string  $file
     * @return bool
     */
    private static function isProjectCode(string $file): bool
    {
        $root = dirname(__DIR__, 3).DIRECTORY_SEPARATOR;

        return str_starts_with($file, $root)
            && ! str_starts_with($file, $root.'vendor'.DIRECTORY_SEPARATOR)
            && ! str_starts_with($file, $root.'storage'.DIRECTORY_SEPARATOR);
    }
}
