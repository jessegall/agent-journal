<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ContainerTagScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A domain never hands core its classes through a container tag: a tag core declares or collects with tagged() is a
 * way around the rule that core never reaches into a domain, so the domain registers with core's registry instead.
 * A tag a domain or core keeps to itself is fine.
 */
final class ContainerTagsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_domain_tags_a_class_under_a_tag_core_reads(): void
    {
        $faults = $this->faultsIn([base_path('app')], DomainFileReader::domainCode());

        $this->assertNoResults($faults, 'Register it with core instead of tagging it: ');
    }

    public function test_a_core_constant_and_a_tag_core_collects_are_listed(): void
    {
        $faults = $this->faultsIn(
            [base_path('tests/Fixtures/ContainerTags/Core')],
            [base_path('tests/Fixtures/ContainerTags/Domain')],
        );
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php:16',
            'tests/Fixtures/ContainerTags/Domain/TaggedServiceProvider.php:17',
        ], $locations);
    }

    /**
     * The tags of the domain folders that core declares (an App\ constant) or collects with tagged().
     *
     * @param  list<string>  $coreFolders
     * @param  list<string>  $domainFolders
     * @return list<string>
     */
    private function faultsIn(array $coreFolders, array $domainFolders): array
    {
        $collectedByCore = $this->tagsCollectedIn($coreFolders);
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ContainerTagScan::class, $domainFolders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $isCoreTag = str_starts_with($result['tag'], 'App\\') || in_array($result['tag'], $collectedByCore, true);

                if ($result['use'] === 'tag' && $isCoreTag) {
                    $faults[] = "{$file}:{$result['line']}\t{$result['tag']}";
                }
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function tagsCollectedIn(array $folders): array
    {
        $tags = [];

        foreach (ArchitectureTester::findingsInFolders(ContainerTagScan::class, $folders) as $results) {
            foreach ($results as $result) {
                if ($result['use'] === 'tagged') {
                    $tags[] = $result['tag'];
                }
            }
        }

        return $tags;
    }
}
