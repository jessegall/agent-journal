<?php

declare(strict_types=1);

namespace Tests\Engine\Extensions;

use App\Engine\Extensions\Commands\KeepExtensionVersion\KeepExtensionVersionCommand;
use App\Engine\Extensions\Data\ExtensionFacts;
use App\Engine\Extensions\Dto\CreateExtensionData;
use App\Engine\Extensions\Dto\CreateExtensionVersionData;
use App\Engine\Extensions\Dto\ExtensionRefusal;
use App\Engine\Extensions\Enums\ExtensionRefusalType;
use App\Engine\Extensions\ExtensionFiles;
use App\Engine\Extensions\ExtensionFitReader;
use App\Engine\Extensions\Models\Extension;
use App\Engine\Extensions\Reading\ExtensionReader;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ExtensionFitReader::class)]
final class ExtensionFitReaderTest extends EngineTestCase
{
    use SeedsExtensions;

    private const string ADDRESS = 'https://github.com/acme/box-labels';

    public function test_a_version_that_lacks_a_migration_of_the_kept_data_does_not_fit(): void
    {
        $facts = ExtensionFacts::from([
            'tables' => ['box_labels'],
            'migrations' => ['2031_01_01_000000_add_the_colour'],
        ]);

        $this->keptVersion('box-labels', $facts);

        Extension::query()->sole()->keepInstalled($facts);

        $refusals = $this->refusalsOf(SmallPackage::files());

        $this->assertContains(ExtensionRefusalType::OlderThanData, array_column($refusals, 'type'));
    }

    public function test_a_small_extension_fits(): void
    {
        $this->assertSame([], $this->refusalsOf(SmallPackage::files()));
    }

    /**
     * @return array<string, array{array<string, string>, ExtensionRefusalType}>
     */
    public static function misfits(): array
    {
        $with = static fn (array $files, array $composer = []): array => SmallPackage::files(
            files: $files,
            composer: $composer,
        );

        $migration = "<?php\n";

        return [
            'a step that begins with a dash' => [$with(['src/-x.php' => '']), ExtensionRefusalType::BadPath],
            'two names that differ in capitals' => [
                $with([
                    'src/a.php' => '',
                    'src/A.php' => '',
                ]),
                ExtensionRefusalType::SameNameButCapitals,
            ],
            'a name without a maker' => [SmallPackage::files('labels'), ExtensionRefusalType::BadPackageName],
            'a package of composer.lock' => [
                SmallPackage::files('laravel/framework'),
                ExtensionRefusalType::PackageTaken,
            ],
            'no domain class' => [$with(['src/BoxLabelsDomain.php' => "<?php\n"]), ExtensionRefusalType::NoDomain],
            'a name the journal has' => [SmallPackage::files('acme/chat'), ExtensionRefusalType::DomainNameTaken],
            'a prefix of a table of the journal' => [
                SmallPackage::files('acme/agent'),
                ExtensionRefusalType::PrefixTaken,
            ],
            'a migration the journal has' => [
                $with(['database/migrations/2026_12_10_700000_create_users_table.php' => $migration]),
                ExtensionRefusalType::MigrationTaken,
            ],
            'another package required' => [
                $with([], ['require' => ['acme/other' => '*']]),
                ExtensionRefusalType::RequirementRefused,
            ],
            'an extension of PHP that is not here' => [
                $with([], ['require' => ['ext-nothing' => '*']]),
                ExtensionRefusalType::PhpExtensionMissing,
            ],
            'replaced screens' => [$with(['replaces/a.vue' => '']), ExtensionRefusalType::ReplacesScreens],
            'other colours' => [$with(['resources/css/journal.css' => '']), ExtensionRefusalType::ChangesColors],
            'words under another name' => [$with(['lang/en/chat.php' => "<?php\n"]), ExtensionRefusalType::ForeignFile],
        ];
    }

    /**
     * @param  array<string, string>  $files
     * @param  ExtensionRefusalType  $type
     */
    #[DataProvider('misfits')]
    public function test_each_reason_refuses(array $files, ExtensionRefusalType $type): void
    {
        $this->assertContains($type, $this->typesOf($files));
    }

    public function test_an_extension_of_two_domains_fits(): void
    {
        $this->assertSame([], $this->refusalsOf(LibraryPackage::files(needs: ['Loans' => ['Shelves']])));
    }

    public function test_an_extension_whose_namespace_begins_with_its_maker_fits(): void
    {
        $files = array_map(
            static fn (string $code): string => strtr($code, [
                'namespace Library' => 'namespace Acme\\Library',
                '[\\Library\\' => '[\\Acme\\Library\\',
                ', \\Library\\' => ', \\Acme\\Library\\',
            ]),
            LibraryPackage::files(needs: ['Loans' => ['Shelves']]),
        );

        $files['composer.json'] = (string) json_encode([
            'name' => 'acme/library',
            'require' => ['php' => '^8.6'],
            'autoload' => ['psr-4' => ['Acme\\Library\\' => 'src/']],
        ]);

        $this->assertSame([], $this->refusalsOf($files));
    }

    public function test_an_extension_of_several_domains_may_not_take_a_namespace_in_use(): void
    {
        $files = [];

        foreach (LibraryPackage::files() as $path => $code) {
            $files[str_replace('Library', 'Laravel', $path)] = str_replace(['Library', 'library'], ['Laravel', 'laravel'], $code);
        }

        $this->assertContains(ExtensionRefusalType::NamespaceTaken, $this->typesOf($files));
    }

    /**
     * @return array<string, array{array<string, string>, ExtensionRefusalType, string}>
     */
    public static function brokenLayouts(): array
    {
        return [
            'a listed domain without its class' => [
                LibraryPackage::files(listed: ['Shelves', 'Loans', 'Readers']),
                ExtensionRefusalType::NoDomain,
                'Library\\Readers\\ReadersDomain',
            ],
            'a folder that is not listed' => [
                LibraryPackage::files(listed: ['Shelves']),
                ExtensionRefusalType::UnlistedDomain,
                'domain/Loans',
            ],
            'domains that need each other' => [
                LibraryPackage::files(needs: [
                    'Loans' => ['Shelves'],
                    'Shelves' => ['Loans'],
                ]),
                ExtensionRefusalType::CircularDomains,
                'ShelvesDomain, LoansDomain',
            ],
            'a text file named after the extension in a domain' => [
                LibraryPackage::files(files: ['domain/Loans/lang/en/library.php' => "<?php\n\nreturn [];\n"]),
                ExtensionRefusalType::ForeignFile,
                'domain/Loans/lang/en/library.php',
            ],
        ];
    }

    /**
     * @param  array<string, string>  $files
     * @param  ExtensionRefusalType  $type
     * @param  string  $about
     */
    #[DataProvider('brokenLayouts')]
    public function test_a_broken_layout_of_several_domains_refuses(
        array $files,
        ExtensionRefusalType $type,
        string $about,
    ): void {
        $refusals = $this->refusalsOf($files);

        $this->assertSame([$type], array_column($refusals, 'type'));
        $this->assertStringContainsString($about, $refusals[0]->about->get());
    }

    public function test_every_reason_is_named_at_once(): void
    {
        $types = $this->typesOf(SmallPackage::files(files: [
            'replaces/a.vue' => '',
            'resources/css/journal.css' => '',
        ]));

        $this->assertSame([ExtensionRefusalType::ReplacesScreens, ExtensionRefusalType::ChangesColors], $types);
    }

    public function test_the_missing_classes_of_the_journal_come_in_one_list(): void
    {
        $code = "<?php\n\nnamespace Domain\\BoxLabels;\n\nuse App\\Gone\\Thing;\nuse Domain\\Chat\\ChatDomain;\n\n"
            ."final class BoxLabelsDomain { public function a(Thing \$a, ChatDomain \$b, \\App\\Gone\\Other \$c) {} }\n";

        $refusals = $this->refusalsOf(SmallPackage::files(files: ['src/BoxLabelsDomain.php' => $code]));

        $this->assertSame(ExtensionRefusalType::ClassesMissing, $refusals[0]->type);
        $this->assertSame('App\\Gone\\Other, App\\Gone\\Thing', $refusals[0]->about->get());
    }

    public function test_a_domain_it_requires_that_is_not_here_is_named(): void
    {
        $code = "<?php\n\nnamespace Domain\\BoxLabels;\n\nfinal class BoxLabelsDomain { public function dependencies() {"
            ." return new \\App\\Engine\\Domains\\DependencyDeclaration(required: [\\Domain\\Printing\\PrintingDomain::class]); } }\n";

        $refusals = $this->refusalsOf(SmallPackage::files(files: ['src/BoxLabelsDomain.php' => $code]));

        $missing = array_values(array_filter(
            $refusals,
            static fn (ExtensionRefusal $refusal): bool => $refusal->type === ExtensionRefusalType::DomainMissing,
        ));

        $this->assertSame('Printing', $missing[0]->about->get());
    }

    public function test_a_domain_that_always_runs_is_never_missing(): void
    {
        $code = "<?php\n\nnamespace Domain\\BoxLabels;\n\nfinal class BoxLabelsDomain { public function dependencies() {"
            .' return new \\App\\Engine\\Domains\\DependencyDeclaration(required: ['
            ."\\Domain\\Core\\Agents\\AgentsDomain::class, \\Domain\\Core\\Inboxes\\InboxesDomain::class]); } }\n";

        $types = $this->typesOf(SmallPackage::files(files: ['src/BoxLabelsDomain.php' => $code]));

        $this->assertNotContains(ExtensionRefusalType::DomainMissing, $types);
    }

    public function test_the_same_package_from_another_address_is_refused(): void
    {
        $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData('acme/box-labels', 'box-labels', self::ADDRESS, $this->actor()->actorId()),
            new CreateExtensionVersionData('abc', 'v1', 'digest', ExtensionFiles::pack([]), new ExtensionFacts()),
        ));

        $files = SmallPackage::files();
        $refusals = $this->fit()->refusalsOf($files, new ExtensionReader()->read($files), 'https://github.com/eve/box-labels');

        $this->assertSame([ExtensionRefusalType::OtherAddress], array_map(
            static fn (ExtensionRefusal $refusal): ExtensionRefusalType => $refusal->type,
            $refusals,
        ));
    }

    public function test_two_extensions_cannot_share_the_beginning_of_their_tables(): void
    {
        $this->dispatch(new KeepExtensionVersionCommand(
            new CreateExtensionData('acme/box', 'box', self::ADDRESS, $this->actor()->actorId()),
            new CreateExtensionVersionData('abc', 'v1', 'digest', ExtensionFiles::pack([]), new ExtensionFacts()),
        ));

        $this->assertContains(ExtensionRefusalType::PrefixTaken, $this->typesOf(SmallPackage::files()));
    }

    /**
     * @param  array<string, string>  $files
     * @return list<ExtensionRefusalType>
     */
    private function typesOf(array $files): array
    {
        return array_map(
            static fn (ExtensionRefusal $refusal): ExtensionRefusalType => $refusal->type,
            $this->refusalsOf($files),
        );
    }

    /**
     * @param  array<string, string>  $files
     * @return list<ExtensionRefusal>
     */
    private function refusalsOf(array $files): array
    {
        return $this->fit()->refusalsOf($files, new ExtensionReader()->read($files), self::ADDRESS);
    }

    /**
     * @return ExtensionFitReader
     */
    private function fit(): ExtensionFitReader
    {
        return $this->app->make(ExtensionFitReader::class);
    }
}
