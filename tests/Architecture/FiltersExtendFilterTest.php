<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Http\Pages\ListPage\Contracts\Filter;
use App\Support\Reflection\Reflector;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Support\DeclaredClassScan;
use Tests\Fixtures\FiltersExtendFilter\DemoOwnerFilter;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every class or enum named a filter implements the one Filter contract.
 */
final class FiltersExtendFilterTest extends TestCase
{
    public function test_a_filter_outside_the_contract_is_found(): void
    {
        $this->assertSame([DemoOwnerFilter::class], $this->faults([dirname(__DIR__).'/Fixtures/FiltersExtendFilter']));
    }

    public function test_every_filter_implements_the_filter_contract(): void
    {
        $root = dirname(__DIR__, 2);

        $this->assertSame(
            [],
            $this->faults([$root.'/app', ...(DomainFileReader::pathsMatching($root.'/domain/*/src'))]),
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<class-string>
     */
    private function faults(array $folders): array
    {
        $classes = array_keys(DeclaredClassScan::in($folders));
        $faults = array_values(array_filter($classes, $this->isFilterOutsideContract(...)));
        sort($faults);

        return $faults;
    }

    /**
     * @param  class-string  $class
     */
    private function isFilterOutsideContract(string $class): bool
    {
        $isNamedFilter = str_ends_with($class, 'Filter') && $class !== Filter::class;

        return $isNamedFilter && ! Reflector::extendsType($class, Filter::class);
    }
}
