<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\CorePages;
use App\Support\ClientDeclarations;
use App\Web\Declarations\RegisteredPage;
use App\Web\Declarations\RegisteredSection;
use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Architecture\Support\NativeComponentScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A declared layout mounts only a registered native part, never a Home pane or a name nothing resolves, and every
 * Vue file of a page folder is owned: registered, or imported by the code that shows it.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class PageOwnersTest extends TestCase
{
    public function test_a_part_nobody_registers_a_pane_and_a_name_that_is_no_literal_are_caught(): void
    {
        $findings = ScanCache::findingsInFolders(new NativeComponentScan(), [dirname(__DIR__).'/Fixtures/NativeParts']);

        $this->assertSame(
            ['NativePartNames.php:21 fixture/UnknownPart', 'NativePartNames.php:22 web/AskInboxPane', 'NativePartNames.php:23 a name that is no literal'],
            array_map(
                fn (string $fault) => substr($fault, (int) strpos($fault, 'NativePartNames.php')),
                $this->unknownParts($findings, ['fixture/KnownPart']),
            ),
        );
    }

    public function test_every_native_part_a_layout_mounts_is_a_registered_part(): void
    {
        $findings = ScanCache::findingsInFolders(new NativeComponentScan(), [app_path(), ...DomainFiles::domainCode()]);
        $unknown = $this->unknownParts($findings, array_keys($this->app->make(ClientDeclarations::class)->nativeParts()));

        $this->assertNoResults($unknown, "Not a registered native part:\n".implode("\n", $unknown));
    }

    public function test_an_orphan_page_file_is_caught_and_an_imported_child_and_a_registered_file_are_not(): void
    {
        $layout = new FrontendLayout(dirname(__DIR__).'/Fixtures/PageOwners', [], ['@/' => 'resources/js/']);

        $this->assertSame(
            ['resources/js/pages/sample/Orphan.vue is no registered page, section or native part, and no code imports it'],
            $layout->unownedPageFiles(['resources/js/pages/sample/Registered.vue']),
        );
    }

    public function test_every_page_file_is_registered_or_imported(): void
    {
        $unowned = FrontendLayout::ofProject(base_path())->unownedPageFiles($this->registeredFiles());

        $this->assertNoResults($unowned, implode("\n", $unowned));
    }

    /**
     * @param  array<string, list<array{line: int, name: string|null}>>  $findings
     * @param  list<string>  $known
     * @return list<string>
     */
    private function unknownParts(array $findings, array $known): array
    {
        $unknown = [];

        foreach ($findings as $path => $parts) {
            foreach ($parts as $part) {
                if ($part['name'] === null || ! in_array($part['name'], $known, true)) {
                    $name = $part['name'] ?? 'a name that is no literal';
                    $unknown[] = substr($path, strlen(base_path()) + 1).":{$part['line']} {$name}";
                }
            }
        }

        return $unknown;
    }

    /**
     * Every component file the declarations register, and the guest layout, as paths from the project root.
     *
     * @return list<string>
     */
    private function registeredFiles(): array
    {
        $declarations = $this->app->make(ClientDeclarations::class);
        $files = [
            ...array_map(fn (RegisteredPage $page) => $page->componentFile, $declarations->pages()),
            ...array_filter(array_map(fn (RegisteredPage $page) => $page->windowFile, $declarations->pages())),
            ...array_map(fn (RegisteredSection $section) => $section->componentFile, $declarations->sections()),
            ...array_values($declarations->nativeParts()),
            CorePages::loginOwner()->presentationFile('login', CorePages::login()->component, true),
        ];

        return array_map(
            fn (string $file) => str_starts_with($file, '/') ? substr((string) realpath($file), strlen(base_path()) + 1) : $file,
            $files,
        );
    }
}
