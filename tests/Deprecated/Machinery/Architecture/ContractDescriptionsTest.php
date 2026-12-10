<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Support\Reflection\ReflectedMethod;
use App\Support\Reflection\Reflector;
use LogicException;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\InterfacesDeclared;
use Tests\Architecture\TestCase;
use Tests\Fixtures\ContractDescriptions\UndescribedContract;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every method an interface or an abstract class declares has a short description above it, so a class that
 * implements or extends it knows when the method is called or what it answers; an override needs none.
 */
#[TimeLimit(seconds: 60, reason: 'It reads every class of app and the domains.')]
final class ContractDescriptionsTest extends TestCase
{
    private const string FIXTURE = 'tests/Deprecated/Fixtures/ContractDescriptions/UndescribedContract.php';

    private const string HOW_TO_FIX = 'Describe each of these methods in a doc comment of one or two lines: ';

    public function test_every_method_of_an_interface_or_abstract_class_is_described(): void
    {
        $undescribed = $this->undescribedIn(DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]));

        $this->assertNoResults($undescribed, self::HOW_TO_FIX.implode("\n", $undescribed));
    }

    public function test_a_method_without_a_description_is_found(): void
    {
        $this->assertSame([UndescribedContract::class.'::count'], $this->undescribedIn([base_path(self::FIXTURE)]));
    }

    /**
     * @param  list<string>  $files
     * @return list<string> each undescribed method as Class::method
     */
    private function undescribedIn(array $files): array
    {
        $types = [
            ...ArchitectureTester::findings(InterfacesDeclared::class, $files),
            ...ArchitectureTester::findings(ClassesDeclared::class, $files),
        ];
        $undescribed = [];

        foreach ($types as $name) {
            $type = Reflector::find($name)->getOrThrow(new LogicException("{$name} does not load."));

            if (! $type->isInterface() && ! ($type->isAbstract() && $type->isClass())) {
                continue;
            }

            foreach ($type->methods() as $method) {
                if ($this->needsDescription($method, $type)) {
                    $undescribed[] = "{$name}::{$method->name()}";
                }
            }
        }

        sort($undescribed);

        return $undescribed;
    }

    /**
     * @param  Reflector<object>  $type
     */
    private function needsDescription(ReflectedMethod $method, Reflector $type): bool
    {
        return $method->declaringClass()->name() === $type->name()
            && ! $method->isPrivate()
            && $method->documentationComment()->isEmpty()
            && ! $this->overridesAParent($method, $type);
    }

    /**
     * @param  Reflector<object>  $type
     */
    private function overridesAParent(ReflectedMethod $method, Reflector $type): bool
    {
        $others = [...array_slice($type->lineage(), 1), ...$type->interfaces()];

        return array_any($others, fn (Reflector $other) => $other->hasMethod($method->name()));
    }
}
