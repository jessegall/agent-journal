<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TypesDeclared;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

final class DataOverlapTest extends TestCase
{
    private const int SHARED_FIELD_MINIMUM = 5;

    private const int RESOURCE_FIELD_MINIMUM = 4;

    #[TimeLimit(seconds: 25, reason: 'It compares the declared fields of concrete Data, Dto and Resource classes.')]
    public function test_data_classes_share_fields_through_a_value_class(): void
    {
        $found = $this->overlaps([app_path(), ...DomainFileReader::domainCode()]);
        $findings = array_map(fn (array $pair) => implode(' and ', array_map(self::locationOf(...), $pair)), $found);

        $this->assertNoResults($findings, 'Extract the repeated properties into a shared value.');
    }

    public function test_five_shared_fields_and_most_of_a_resource_are_found(): void
    {
        $folder = 'tests/Fixtures/DataOverlap';
        require_once base_path($folder.'/ExamplePayloads.php');
        $pairs = array_map(fn (array $pair) => array_map(class_basename(...), $pair), $this->overlaps([base_path($folder)]));

        $this->assertSame([['FirstPayload', 'SecondPayload'], ['EntryResource', 'EntryPreview']], $pairs);
    }

    /**
     * @param  list<string>  $folders
     * @return list<array{class-string, class-string}>
     */
    private function overlaps(array $folders): array
    {
        /** @var list<class-string> $classes */
        $classes = array_column(
            array_merge(...array_values(ArchitectureTester::findingsInFolders(TypesDeclared::class, $folders))),
            'name',
        );
        $fields = [];
        $resources = [];

        foreach ($classes as $class) {
            if (! Reflector::extendsType($class, BaseData::class)) {
                continue;
            }

            $type = Reflector::of($class);

            if ($type->isAbstract()) {
                continue;
            }

            $fields[$class] = self::fields($type);

            if (Reflector::matchesType($class, Resource::class) && str_ends_with($type->shortName(), 'Resource')) {
                $resources[$class] = substr($type->shortName(), 0, -strlen('Resource'));
            }
        }

        $findings = [];
        $types = array_keys($fields);

        foreach ($types as $index => $first) {
            foreach (array_slice($types, $index + 1) as $second) {
                $overlap = count(array_intersect_assoc($fields[$first], $fields[$second]));

                if ($overlap >= self::SHARED_FIELD_MINIMUM
                    || self::sharesResource($first, $second, $overlap, $resources, $fields)
                    || self::sharesResource($second, $first, $overlap, $resources, $fields)) {
                    $findings[] = [$first, $second];
                }
            }
        }

        return $findings;
    }

    /** @param Reflector<object> $type
     * @return array<string, string>
     */
    private static function fields(Reflector $type): array
    {
        $fields = [];

        foreach ($type->declaredProperties() as $property) {
            $isField = $property->isPublic() && ! $property->isStatic() && ! $property->isMarkedWith(Computed::class);

            if ($isField && ! self::isRelation($property)) {
                $fields[$property->name()] = self::propertyType($property);
            }
        }

        return $fields;
    }

    /**
     * Whether the property holds a relation the resource generator writes: a collection of resources, or
     * a resource; two resources of related models share those by design.
     */
    private static function isRelation(ReflectedProperty $property): bool
    {
        $type = self::propertyType($property);

        return $property->isMarkedWith(DataCollectionOf::class) || preg_match('/\w+Resource\b/', $type) === 1;
    }

    private static function propertyType(ReflectedProperty $property): string
    {
        return $property->type()->map(fn (DeclaredType $type) => $type->text)->getOrElse('');
    }

    /** @param class-string $class */
    private static function locationOf(string $class): string
    {
        $file = Reflector::of($class)->fileName()->get();

        return substr($file, strlen(base_path()) + 1)." ({$class})";
    }

    /**
     * @param  array<string, string>  $resources
     * @param  array<string, array<string, string>>  $fields
     */
    private static function sharesResource(string $resource, string $other, int $overlap, array $resources, array $fields): bool
    {
        return $overlap >= self::RESOURCE_FIELD_MINIMUM && isset($resources[$resource])
            && str_starts_with(class_basename($other), $resources[$resource])
            && $overlap * 2 > count($fields[$resource]);
    }
}
