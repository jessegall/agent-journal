<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\RawReflectionScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Native reflection is used only inside the wrapper's own files: anywhere else a native reflector, or a PHP function
 * that asks about a type by its name, is found with the wrapper call to use; inside those files a public signature
 * naming a native reflector is found, so native handles never leave the wrapper.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class RawReflectionTest extends TestCase
{
    private const string CONSTRUCTION = 'Use Reflector::of($target), or reflect() of the Reflects trait.';

    private const string ATTRIBUTES = 'Use Reflector::attributes(X::class), attribute(X::class) or hasAttribute(X::class).';

    public function test_native_reflection_is_found_by_its_resolved_name_and_its_receivers_declared_type(): void
    {
        $this->assertSame(
            [
                "18 new ReflectionClass\n".self::CONSTRUCTION,
                "23 new ReflectionMethod\n".self::CONSTRUCTION,
                "28 ReflectionProperty::getAttributes()\n".self::ATTRIBUTES,
                "33 ReflectionProperty::getAttributes()\n".self::ATTRIBUTES,
                "34 ReflectionAttribute::newInstance()\nUse Reflector::attribute(X::class), which builds the attribute.",
                "38 ReflectionNamedType type\nUse a Reflector or the answer it gives.",
                "40 instanceof ReflectionUnionType\n".self::CONSTRUCTION,
                "45 ReflectionMethod::createFromMethodName()\n".self::CONSTRUCTION,
                "52 new ReflectionClass\n".self::CONSTRUCTION,
                "57 getAttributes() on a receiver of unknown type\nUse an explicit type for the receiver, so the reflection check can decide.",
                "65 new ReflectionProperty\n".self::CONSTRUCTION,
                "70 class_exists()\nUse Reflector::exists(\$name) and Reflector::of(\$name)->isClass().",
                "71 is_subclass_of()\nUse Reflector::of(\$target)->isSubclassOf(X::class) or ->implements(X::class).",
                "72 method_exists()\nUse Reflector::of(\$target)->hasMethod(\$name).",
                "73 instanceof on a type held as a name\nUse Reflector::of(\$type)->isInstance(\$value).",
            ],
            $this->findings(new RawReflectionScan(), 'RawReflectionUses.php'),
        );
    }

    public function test_the_wrapper_an_eloquent_row_read_a_factory_and_a_comment_pass(): void
    {
        $scan = new RawReflectionScan();

        $this->assertSame([], [
            ...$this->findings($scan, 'RawReflectionControls.php'),
            ...$this->findings($scan, 'RawReflectionFactory.php'),
        ]);
    }

    public function test_a_wrapper_file_uses_native_reflection_without_exposing_it_in_a_public_signature(): void
    {
        $scan = new RawReflectionScan(['tests/Fixtures/RawReflection/RawReflectionWrapper.php']);

        $this->assertSame(
            ["32 ReflectionClass in a public signature\nUse a private native handle and a public answer that names no native reflector."],
            $this->findings($scan, 'RawReflectionWrapper.php'),
        );
    }

    public function test_no_code_outside_the_wrapper_uses_native_reflection(): void
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new RawReflectionScan(), [app_path(), ...DomainFiles::domainCode()]) as $path => $findings) {
            foreach ($findings as $finding) {
                $found[] = substr($path, strlen(base_path()) + 1).":{$finding['line']} {$finding['message']}";
            }
        }

        $this->assertNoResults($found, implode("\n", $found));
    }

    /**
     * @return list<string>
     */
    private function findings(RawReflectionScan $scan, string $fixture): array
    {
        return array_map(
            fn (array $finding) => "{$finding['line']} {$finding['message']}",
            ScanCache::findings($scan, [dirname(__DIR__)."/Fixtures/RawReflection/{$fixture}"]),
        );
    }
}
