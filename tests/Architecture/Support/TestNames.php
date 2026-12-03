<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;
use ReflectionAttribute;
use ReflectionClass;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\Attributes\TestsMiddleware;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\Entries\Attributes\TestsState;
use Tests\Support\ScanCache\ScanCache;

/**
 * A test is named after the class it tests: an entry test is that class's name, a command's without its Command
 * suffix, plus Test; a machinery test starts with the name of an engine class it proves and may add the part it proves.
 */
final class TestNames
{
    private const string TEST_SUFFIX = 'Test';

    /**
     * Each test class under these folders named for something other than what it tests, by its full name.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    public static function misnamedIn(array $folders): array
    {
        $classes = ScanCache::findings(new ClassesDeclared(), DomainFiles::in($folders));
        $misnamed = array_values(array_filter(array_map(self::faultOf(...), $classes)));
        sort($misnamed);

        return $misnamed;
    }

    private static function faultOf(string $class): string|null
    {
        if (! class_exists($class)) {
            return null;
        }

        $type = new ReflectionClass($class);
        $name = $type->getShortName();
        $entryName = self::entryNameOf($type);

        if ($entryName !== null) {
            return $name === $entryName.self::TEST_SUFFIX ? null : $class;
        }

        $subjects = array_map(self::machinerySubjectOf(...), $type->getAttributes(TestsMachinery::class));

        if ($subjects === [] || self::startsWithAny($name, $subjects)) {
            return null;
        }

        return $class;
    }

    /**
     * The name an entry test carries before Test, from its one entry attribute.
     *
     * @param  ReflectionClass<object>  $type
     */
    private static function entryNameOf(ReflectionClass $type): string|null
    {
        foreach ($type->getAttributes() as $attribute) {
            $instance = $attribute->newInstance();
            $subject = match (true) {
                $instance instanceof TestsCommand => Str::replaceEnd('Command', '', class_basename($instance->command)),
                $instance instanceof TestsState, $instance instanceof TestsRead,
                $instance instanceof TestsMiddleware, $instance instanceof TestsMcpTool => class_basename($instance->entryName()),
                default => null,
            };

            if ($subject !== null) {
                return $subject;
            }
        }

        return null;
    }

    /**
     * @param  ReflectionAttribute<TestsMachinery>  $attribute
     */
    private static function machinerySubjectOf(ReflectionAttribute $attribute): string
    {
        return class_basename($attribute->newInstance()->subject);
    }

    /**
     * @param  list<string>  $subjects
     */
    private static function startsWithAny(string $name, array $subjects): bool
    {
        foreach ($subjects as $subject) {
            if (str_starts_with($name, $subject)) {
                return true;
            }
        }

        return false;
    }
}
