<?php

declare(strict_types=1);

namespace Tests\Install;

use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\ExtensionVerdicts;
use Tests\Architecture\Support\ExtensionNameWords;
use Tests\Architecture\Validators\Architecture\FileFunctionValidator;
use Tests\Architecture\Validators\Architecture\HttpContainerAccessScan;
use Tests\Architecture\Validators\Architecture\SharedCodeValidator;
use Tests\Architecture\Validators\Architecture\StaticCacheScan;
use Tests\Architecture\Validators\CodeStyle\EmptyDefaultScan;
use Tests\Architecture\Validators\CodeStyle\NegatedConditionScan;
use Tests\Architecture\Validators\CodeStyle\TrailingNullScan;
use Tests\Architecture\Validators\CodeStyle\UntypedConstantScan;
use Tests\Architecture\Validators\Data\JsonDecodeScan;
use Tests\Architecture\Validators\Domains\UnlistedStateValidator;
use Tests\Architecture\Validators\Facts\CallScan;
use Tests\Architecture\Validators\Models\GrowingTableValidator;
use Tests\Architecture\Validators\Models\ModelClauseValidator;
use Tests\Architecture\Validators\Pages\EndpointRequestValidator;
use Tests\Architecture\Validators\Pages\HttpRequestScan;
use Tests\Architecture\Validators\Pages\PageSelectionValidator;
use Tests\Architecture\Validators\Pages\ReservedPagePropValidator;
use Tests\Architecture\Validators\Tests\LiteralSentenceAssertionScan;
use Tests\Architecture\Validators\Tests\TestClassMethodScan;
use Tests\Architecture\Validators\Wording\ClassTermValidator;
use Tests\Architecture\Validators\Wording\CommentValidator;
use Tests\Architecture\Validators\Wording\NameGrammarValidator;
use Tests\Architecture\Validators\Wording\RepositoryNameScan;
use Tests\Architecture\Validators\Wording\UserWordValidator;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

#[TestSubject('tests/bin/extension.php')]
final class ExtensionCheckTest extends EngineTestCase
{
    #[TimeLimit(seconds: 90, reason: 'It compares the extension with the journal code.')]
    public function test_shared_code_findings_name_both_extension_and_journal_locations(): void
    {
        $shelf = File::get(base_path('tests/Fixtures/SharedCode/BookShelf.php'));
        $store = File::get(base_path('tests/Fixtures/SharedCode/LampStore.php'));
        $finder = File::get(base_path('app/Engine/Domains/DomainRegistry.php'));

        $findings = $this->findingsOfPlanted([SharedCodeValidator::class], [
            'src/BookShelf.php' => $shelf,
            'src/LampStore.php' => $store,
            'src/DomainRegistry.php' => $finder,
        ]);

        $this->assertArrayHasKey(SharedCodeValidator::class, $findings);

        $groups = $findings[SharedCodeValidator::class];
        $methods = array_values(array_filter($groups, static fn (string $group): bool => str_contains($group, 'BookShelf::widest')));
        $journal = array_values(array_filter($groups, static fn (string $group): bool => str_contains($group, 'DomainRegistry::presentDomains')));

        $this->assertCount(1, $methods);
        $this->assertStringContainsString('src/BookShelf.php:12', $methods[0]);
        $this->assertStringContainsString('src/LampStore.php:29', $methods[0]);
        $this->assertCount(1, $journal, implode("\n", $groups));
        $this->assertStringContainsString('src/DomainRegistry.php:443', $journal[0]);
        $this->assertStringContainsString('app/Engine/Domains/DomainRegistry.php:443', $journal[0]);
    }

    #[TimeLimit(seconds: 120, reason: 'It runs the checker, type systems and the fixture’s own test suites.')]
    public function test_the_example_extension_passes_its_own_checks(): void
    {
        $path = base_path('tests/Fixtures/Packages/test-extension');
        $types = resource_path('js/generated/types/testextension');

        if (! File::exists($types.'/index.ts')) {
            $this->beforeApplicationDestroyed(static fn () => File::delete($types.'/index.ts'));
        }

        $command = [
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/test-extension',
            '--path='.$path,
            '--rule=FileFunctionValidator',
            '--rule=CommentValidator',
            '--rule=ExtensionShapeValidator',
            '--rule=ExtensionNameValidator',
            '--rule=ExtensionShorteningValidator',
        ];

        try {
            $check = Process::timeout(115)->path(base_path())->run($command);
        } catch (ProcessTimedOutException $error) {
            $output = $error->result->output()."\n".$error->result->errorOutput();

            $this->fail($error->getMessage()."\n".$output);
        }

        $output = $check->output();

        $this->assertTrue($check->successful(), $output."\n".$check->errorOutput());
        $this->assertMatchesRegularExpression('/Judged [1-9][0-9]* extension files\./', $output);
        $this->assertStringContainsString("from '../core'", File::get($types.'/index.ts'));

        foreach (['Layout', 'Tables', 'PHP types', 'Architecture', 'Screen types', 'Frontend tests', 'PHP tests'] as $step) {
            $this->assertStringContainsString($step.' · Passed', $output);
        }
    }

    #[TimeLimit(seconds: 120, reason: 'It runs the checker, type systems and the fixture’s own test suites.')]
    public function test_an_example_of_two_domains_passes_the_checks_in_each_of_them(): void
    {
        $path = base_path('tests/Fixtures/Packages/test-library');

        foreach (['testlibraryshelves', 'testlibraryloans'] as $domain) {
            $types = resource_path("js/generated/types/{$domain}/index.ts");

            if (! File::exists($types)) {
                $this->beforeApplicationDestroyed(static fn () => File::delete($types));
            }
        }

        $check = Process::timeout(115)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/test-library',
            '--path='.$path,
            '--rule=FileFunctionValidator',
            '--rule=CommentValidator',
            '--rule=ExtensionShapeValidator',
            '--rule=ExtensionNameValidator',
            '--rule=ExtensionShorteningValidator',
        ]);

        $output = $check->output();

        $this->assertTrue($check->successful(), $output."\n".$check->errorOutput());

        foreach (['Layout', 'Tables', 'PHP types', 'Architecture', 'PHP tests'] as $step) {
            $this->assertStringContainsString($step.' · Passed', $output);
        }
    }

    #[TimeLimit(seconds: 90, reason: 'It reads the journal’s own code once into an empty cache for two rules.')]
    public function test_a_package_that_builds_on_the_journal_gets_no_remark_with_an_empty_or_a_full_cache(): void
    {
        $folder = storage_path('framework/testing/extension-facts-'.Str::random(8));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $files = [
            'src/Http/Requests/RoleRequest.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Requests;

                use App\Http\Requests\RecordRequest;
                use Illuminate\Container\Attributes\Scoped;

                #[Scoped]
                abstract class RoleRequest extends RecordRequest {}
                PHP,
            'src/Http/Requests/RoleCreateRequest.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Requests;

                use Illuminate\Container\Attributes\Scoped;

                #[Scoped]
                final class RoleCreateRequest extends RoleRequest {}
                PHP,
            'src/Http/Controllers/CreateRoleController.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Controllers;

                use Domain\Shelf\Http\Requests\RoleCreateRequest;

                final class CreateRoleController
                {
                    public function __invoke(RoleCreateRequest $request): void {}
                }
                PHP,
            'routes/web.php' => <<<'PHP'
                <?php
                use Domain\Shelf\Http\Controllers\CreateRoleController;
                use Illuminate\Support\Facades\Route;

                Route::post('/roles', CreateRoleController::class);
                PHP,
            'resources/js/components/RolePlace.vue' => <<<'VUE'
                <script setup lang="ts">
                import { router } from "@inertiajs/vue3";

                const again = () => router.reload({ only: ["reader"] });
                </script>

                <template>
                    <button type="button" @click="again" />
                </template>
                VUE,
        ];

        foreach ($files as $name => $code) {
            File::ensureDirectoryExists(dirname("{$folder}/{$name}"));

            File::put("{$folder}/{$name}", $code);
        }

        $paths = array_map(static fn (string $name): string => "{$folder}/{$name}", array_keys($files));
        $rules = [EndpointRequestValidator::class, PageSelectionValidator::class];

        $check = static fn (): array => CodeValidatorRegistry::extensionFindings(
            $folder,
            'Domain\\Shelf\\',
            $paths,
            only: $rules,
        );

        [$empty, $full] = FactCache::inEmptyMemory(static fn (): array => [$check(), $check()]);

        $this->assertSame(5, $empty['files']);
        $this->assertSame([], $empty['findings']);
        $this->assertSame([], $full['findings']);
    }

    #[TimeLimit(seconds: 90, reason: 'It parses the planted files by each rule that reports all it keeps.')]
    public function test_a_rule_whose_journal_test_reports_every_fact_judges_a_package_too(): void
    {
        $rules = [
            StaticCacheScan::class,
            NegatedConditionScan::class,
            HttpContainerAccessScan::class,
            UntypedConstantScan::class,
            ModelClauseValidator::class,
            LiteralSentenceAssertionScan::class,
        ];

        $findings = $this->findingsOfPlanted($rules, [
            'src/Http/Shelves.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http;

                class Shelves
                {
                    const LIMIT = 3;

                    public function count(int $given): int
                    {
                        static $count = 0;

                        if (! ($given > self::LIMIT)) {
                            return $count;
                        }

                        return app(self::class)->count(0);
                    }
                }
                PHP,
            'src/Models/Shelf.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Models;

                use Illuminate\Database\Eloquent\Model;

                class Shelf extends Model
                {
                    public function named(string $name): mixed
                    {
                        return $this->where('name', $name)->get();
                    }
                }
                PHP,
            'tests/ShelfTest.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Tests;

                class ShelfTest
                {
                    public function test_it_says_so(): void
                    {
                        $this->assertSame('The shelf is full now.', 'x');
                    }
                }
                PHP,
        ]);

        foreach ($rules as $rule) {
            $this->assertArrayHasKey($rule, $findings, class_basename($rule));
        }
    }

    #[TimeLimit(seconds: 90, reason: 'It parses the planted files by each rule that filters what it keeps.')]
    public function test_a_rule_whose_journal_test_filters_its_facts_filters_those_of_a_package_alike(): void
    {
        $rules = [
            CallScan::class,
            HttpRequestScan::class,
            JsonDecodeScan::class,
            RepositoryNameScan::class,
            TestClassMethodScan::class,
            TrailingNullScan::class,
        ];

        $findings = $this->findingsOfPlanted($rules, [
            'src/ShelfRepository.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf;

                use Illuminate\Support\Facades\Http;

                class ShelfRepository
                {
                    public function read(string $json, ?string $name): void
                    {
                        $reply = Http::get('https://example.com');
                        $loose = json_decode($json);
                        $this->read($json, null);
                    }
                }
                PHP,
            'src/Jobs/PublishRepository.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Jobs;

                class PublishRepository {}
                PHP,
            'tests/ShelfTest.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Tests;

                use Illuminate\Support\Facades\Event;
                use Tests\Support\EngineTestCase;

                class ShelfTest extends EngineTestCase
                {
                    public function test_it_fakes(): void
                    {
                        Event::fake();
                    }

                    private function assertTrue(): void {}
                }
                PHP,
        ]);

        foreach ($rules as $rule) {
            $this->assertArrayHasKey($rule, $findings, class_basename($rule));
        }

        $this->assertCount(1, $findings[RepositoryNameScan::class]);
    }

    #[TimeLimit(seconds: 30, reason: 'It selects applicable code rules and judges one package source file.')]
    public function test_architecture_judges_the_selected_package_and_ignores_its_neighbor(): void
    {
        $root = sys_get_temp_dir().'/extension-scope-'.Str::random(8);
        $folder = $root.'/chosen';
        $chosen = $folder.'/src/Policies/Chosen.php';
        $neighbor = $root.'/neighbor/src/Neighbor.php';

        File::ensureDirectoryExists(dirname($chosen));
        File::ensureDirectoryExists(dirname($neighbor));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($root));

        $code = <<<'PHP'
            <?php
            namespace Domain\Chosen;

            #[\Illuminate\Database\Eloquent\Attributes\Table('letters')]
            class Letter {}
            class Desk {}
            class MagicDesk {}
            class LetterPolicy
            {
                public function view(): bool { return true; }
            }
            file_get_contents('note.txt');

            function letterCount(): int
            {
                static $count = 0;

                return ++$count;
            }
            PHP;

        File::put($chosen, $code);
        File::put($neighbor, $code);

        $rules = [FileFunctionValidator::class, StaticCacheScan::class, GrowingTableValidator::class];
        $result = CodeValidatorRegistry::extensionFindings($folder, 'Domain\\Chosen\\', [$chosen, $neighbor], only: $rules);
        $findings = $result['findings'][FileFunctionValidator::class];

        $this->assertSame(1, $result['files']);
        $this->assertCount(1, $findings);
        $this->assertStringContainsString('Chosen.php', $findings[0]);
        $this->assertStringContainsString('Chosen.php', $result['findings'][StaticCacheScan::class][0]);
        $this->assertCount(1, $result['findings'][GrowingTableValidator::class]);

        $retained = ['Letter' => 'A user wrote it.'];

        $result = CodeValidatorRegistry::extensionFindings(
            $folder,
            'Domain\\Chosen\\',
            [$chosen],
            retainedModels: $retained,
            only: $rules,
        );

        $this->assertArrayNotHasKey(GrowingTableValidator::class, $result['findings']);
    }

    #[TimeLimit(seconds: 90, reason: 'A name is judged beside every name of the journal, which it reads once.')]
    public function test_a_word_the_package_owns_is_allowed_in_its_names_only(): void
    {
        $folder = storage_path('framework/testing/extension-words-'.Str::random(8));
        $chosen = $folder.'/src/Policies/Chosen.php';

        File::ensureDirectoryExists(dirname($chosen));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        File::put($chosen, <<<'PHP'
            <?php
            namespace Domain\Chosen;

            class Desk {}
            class MagicDesk {}
            class LetterPolicy
            {
                public function view(): bool { return true; }
            }
            PHP);

        $check = static fn (array $owned): string => implode("\n", CodeValidatorRegistry::extensionFindings(
            $folder,
            'Domain\\Chosen\\',
            [$chosen],
            ownedWords: $owned,
            only: [NameGrammarValidator::class],
        )['findings'][NameGrammarValidator::class]);

        $names = $check([]);

        $this->assertStringContainsString('class Desk ', $names);
        $this->assertStringNotContainsString('LetterPolicy::view()', $names);

        $names = $check([
            'desk' => 'The name of a screen in this example.',
            'magic' => 'A term that is still refused in names and prose.',
        ]);

        $this->assertStringNotContainsString('class Desk ', $names);
        $this->assertStringContainsString('holds the forbidden magic', $names);
    }

    public function test_a_package_uses_the_words_of_its_own_domains_models_and_tables(): void
    {
        $files = [
            'src/ShelfDomain.php' => "<?php\nnamespace Domain\\Shelf;\n\nclass ShelfDomain {}\n",
            'src/Models/Ticket.php' => "<?php\nnamespace Domain\\Shelf\\Models;\n\nclass Ticket {}\n",
            'database/migrations/2027_01_01_000000_create_shelf_nonces_table.php' => "<?php\n"
                ."use Illuminate\\Support\\Facades\\Schema;\n\nSchema::create('shelf_nonces', fn () => null);\n",
            'src/Desk.php' => "<?php\nnamespace Domain\\Shelf;\n\n/**\n * A ticket and a nonce on a shelf.\n */\n"
                ."class TicketNonce {}\n\n/**\n * The watchdog.\n */\nclass Watchdog {}\n",
        ];

        $findings = $this->findingsOfThePackageAlone([new NameGrammarValidator(), new CommentValidator()], $files);
        $lines = implode("\n", $findings);

        $this->assertStringNotContainsStringIgnoringCase('ticket', $lines);
        $this->assertStringNotContainsStringIgnoringCase('nonce', $lines);
        $this->assertStringContainsString('class Watchdog ', $lines);
        $this->assertStringContainsString('poetry "watchdog"', $lines);
    }

    public function test_an_owned_word_can_name_an_enum_case(): void
    {
        $files = ['src/DomainIcon.php' => "<?php\nnamespace Domain\\Shelf;\nenum DomainIcon { case Shield; }\n"];
        $rules = [new NameGrammarValidator()];

        $without = implode("\n", $this->findingsOfThePackageAlone($rules, $files));
        $with = implode("\n", $this->findingsOfThePackageAlone($rules, $files, ['shield' => 'An icon.']));

        $this->assertStringContainsString('case DomainIcon::Shield', $without);
        $this->assertStringNotContainsString('case DomainIcon::Shield', $with);
    }

    public function test_a_word_for_users_is_allowed_where_a_package_owns_it_for_something_else(): void
    {
        $code = "<?php\nnamespace Domain\\Shelf;\n\nclass PersonAtDesk {}\n\n/**\n * A human asks.\n */\nclass Asked {}\n";
        $files = ['src/PersonAtDesk.php' => $code];
        $rules = [new UserWordValidator()];

        $without = $this->findingsOfThePackageAlone($rules, $files);
        $with = $this->findingsOfThePackageAlone($rules, $files, ['person' => 'An agent, drawn on the screen.']);

        $this->assertCount(2, $without);
        $this->assertCount(1, $with);
        $this->assertStringEndsWith('src/PersonAtDesk.php:7', $with[0]);
    }

    /**
     * What these rules find in a package made of the files, judged by their own words alone: the journal's code is not
     * read, which only teaches the grammar more verbs and nouns.
     *
     * @param  list<CodeValidator<mixed>>  $rules
     * @param  array<string, string>  $files
     * @param  array<string, non-empty-string>  $ownedWords
     * @return list<string>
     */
    private function findingsOfThePackageAlone(array $rules, array $files, array $ownedWords = []): array
    {
        $folder = $this->plantedPackage($files);
        $paths = array_map(static fn (string $name): string => "{$folder}/{$name}", array_keys($files));

        $facts = DomainFileReader::inExtension(
            $folder,
            static fn (): array => ScanCache::walkScoped($rules, array_fill(0, count($rules), $paths)),
            'Domain\\Shelf\\',
        );

        $words = ExtensionNameWords::of($folder);

        $findings = array_map(
            static fn (CodeValidator $rule, array $read): array => ExtensionVerdicts::of(
                $rule,
                $read,
                $folder,
                'Domain\\Shelf\\',
                $ownedWords,
                $words,
            ),
            $rules,
            $facts,
        );

        return array_merge(...$findings);
    }

    /**
     * A package of the files whose classes load, in a folder that goes with the test.
     *
     * @param  array<string, string>  $files
     * @return string
     */
    private function plantedPackage(array $files): string
    {
        $folder = storage_path('framework/testing/extension-planted-'.Str::random(8));

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        foreach ($files as $name => $code) {
            File::ensureDirectoryExists(dirname("{$folder}/{$name}"));

            File::put("{$folder}/{$name}", $code);
        }

        $loader = require base_path('vendor/autoload.php');

        $loader->addPsr4('Domain\\Shelf\\', "{$folder}/src");

        return $folder;
    }

    /**
     * What these rules find in a package made of the files.
     *
     * @param  list<class-string<CodeValidator<mixed>>>  $rules
     * @param  array<string, string>  $files
     * @return array<string, list<mixed>>
     */
    private function findingsOfPlanted(array $rules, array $files): array
    {
        $folder = $this->plantedPackage($files);
        $paths = array_map(static fn (string $name): string => "{$folder}/{$name}", array_keys($files));

        return CodeValidatorRegistry::extensionFindings($folder, 'Domain\\Shelf\\', $paths, only: $rules)['findings'];
    }

    #[TimeLimit(seconds: 90, reason: 'It compares the extension with the journal code.')]
    public function test_a_state_its_domain_does_not_list_is_found_in_an_extension(): void
    {
        $findings = $this->findingsOfPlanted([UnlistedStateValidator::class], [
            'src/ShelfDomain.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf;

                use App\Engine\Domains\Attributes\Registers;
                use Domain\Shelf\States\ListedState;

                #[Registers(states: [ListedState::class])]
                final class ShelfDomain {}
                PHP,
            'src/States/ListedState.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\States;

                use App\Engine\States\ActorState;
                use App\Engine\States\Attributes\State;
                use Domain\Core\Agents\AgentActorType;

                #[State(AgentActorType::class, 'shelf.listed')]
                final class ListedState extends ActorState {}
                PHP,
            'src/States/LeftOutState.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\States;

                use App\Engine\States\ActorState;
                use App\Engine\States\Attributes\State;
                use Domain\Core\Agents\AgentActorType;

                #[State(AgentActorType::class, 'shelf.left_out')]
                final class LeftOutState extends ActorState {}
                PHP,
        ]);

        $faults = $findings[UnlistedStateValidator::class] ?? [];

        $this->assertCount(1, $faults, implode("\n", $faults));
        $this->assertStringContainsString('Domain\\Shelf\\States\\LeftOutState', $faults[0]);
        $this->assertStringContainsString('src/States/LeftOutState.php:8', $faults[0]);
    }

    #[TimeLimit(seconds: 90, reason: 'It compares the extension with the journal code.')]
    public function test_the_code_of_a_domain_of_an_extension_of_several_is_judged(): void
    {
        $findings = $this->findingsOfPlanted([EmptyDefaultScan::class], [
            'domain/Loans/src/Shelf.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Loans;

                final class Shelf
                {
                    public function labelOf(array $labels): string
                    {
                        return $labels['shelf'] ?? '';
                    }
                }
                PHP,
        ]);

        $faults = $findings[EmptyDefaultScan::class] ?? [];

        $this->assertCount(1, $faults, implode("\n", $faults));
        $this->assertStringContainsString('domain/Loans/src/Shelf.php:8', $faults[0]);
    }

    #[TimeLimit(seconds: 90, reason: 'It compares the extension with the journal code.')]
    public function test_a_page_of_an_extension_that_names_a_prop_of_the_journal_is_refused(): void
    {
        $findings = $this->findingsOfPlanted([ReservedPagePropValidator::class], [
            'src/Http/Pages/ShelfPage.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Pages;

                use App\Http\Pages\PageObject;

                final class ShelfPage extends PageObject
                {
                    public string $example;
                }
                PHP,
        ]);

        $faults = $findings[ReservedPagePropValidator::class] ?? [];

        $this->assertCount(1, $faults, implode("\n", $faults));
        $this->assertStringContainsString('ShelfPage names a prop example', $faults[0]);
    }

    #[TimeLimit(seconds: 90, reason: 'It compares the extension with the journal code.')]
    public function test_a_card_of_an_extension_may_be_named_card(): void
    {
        $findings = $this->findingsOfPlanted([ClassTermValidator::class], [
            'src/Http/Cards/LabelsCard.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Cards;

                use App\Http\Screens\CardObject;

                final class LabelsCard extends CardObject {}
                PHP,
            'src/Data/LabelShelf.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Data;

                use App\Engine\Data\JournalData;

                final class LabelShelf extends JournalData {}
                PHP,
        ]);

        $faults = $findings[ClassTermValidator::class] ?? [];

        $this->assertCount(1, $faults, implode("\n", $faults));
        $this->assertStringContainsString('LabelShelf', $faults[0]);
    }

    #[TimeLimit(seconds: 90, reason: 'It compares the extension with the journal code.')]
    public function test_a_setup_step_of_an_extension_may_have_an_address_of_its_own(): void
    {
        $findings = $this->findingsOfPlanted([EndpointRequestValidator::class], [
            'src/Http/Requests/BoxSetupRequest.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Requests;

                use App\Http\Requests\Setup\SetupStepRequest;
                use Illuminate\Container\Attributes\Scoped;

                #[Scoped]
                final class BoxSetupRequest extends SetupStepRequest {}
                PHP,
            'src/Http/Pages/BoxSetupPage.php' => <<<'PHP'
                <?php
                namespace Domain\Shelf\Http\Pages;

                use App\Http\Layouts\Setups\ExtensionSetupStepPageLayout;
                use App\Http\Screens\Attributes\PageRequest;
                use App\Http\Screens\Attributes\Route;
                use Domain\Shelf\Http\Requests\BoxSetupRequest;

                #[PageRequest(BoxSetupRequest::class)]
                #[Route('/shelf/setup/box', 'shelf.setup.box')]
                final class BoxSetupPage extends ExtensionSetupStepPageLayout {}
                PHP,
        ]);

        $this->assertSame([], $findings);
    }

    #[TimeLimit(seconds: 120, reason: 'It reads the journal’s own code once into an empty cache for two rules.')]
    public function test_the_command_flags_a_line_a_listener_gives_and_not_one_a_state_yields(): void
    {
        $folder = $this->madeUpPackage([
            'src/Listeners/GreetAgent.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Domain\ShelfWatch\Listeners;

                use App\Engine\Bus\Contracts\CommandBus;
                use Domain\Core\Agents\Commands\HoldAgentNotice\HoldAgentNoticeCommand;
                use Domain\Core\Agents\Contracts\AgentNotice;

                /**
                 * Tells an agent something by itself.
                 */
                final readonly class GreetAgent
                {
                    public function __construct(private CommandBus $commands) {}

                    public function handle(AgentNotice $notice): void
                    {
                        $this->commands->dispatch(new HoldAgentNoticeCommand($notice->actorId, $notice->data));
                    }
                }

                PHP,
            'src/States/ShelfWatchRootState.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Domain\ShelfWatch\States;

                use App\Engine\Options\None;
                use App\Engine\States\HeldLine;

                /**
                 * Gives the agent its line.
                 */
                final class ShelfWatchRootState
                {
                    public function tell(): HeldLine
                    {
                        return new HeldLine('shelf', 'A shelf is full.', new None(), new None());
                    }
                }

                PHP,
        ]);

        $check = Process::timeout(115)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'test',
            $folder,
            '--rule=AgentNoticeValidator',
            '--rule=StatePushValidator',
        ]);

        $output = $check->output();

        $this->assertStringContainsString('src/Listeners/GreetAgent.php:', $output, $check->errorOutput());
        $this->assertStringNotContainsString('src/States/ShelfWatchRootState.php:', $output);
        $this->assertStringNotContainsString('StatePushValidator', $output);
        $this->assertFalse($check->successful());
    }

    #[TimeLimit(seconds: 90, reason: 'It runs the checker, which migrates the package on the test database.')]
    public function test_a_table_index_or_column_without_the_name_of_the_extension_fails_at_its_line(): void
    {
        $folder = $this->madeUpPackage([
            'database/migrations/2027_01_01_000000_create_shelf_watch_tables.php' => <<<'PHP'
                <?php

                use Illuminate\Database\Migrations\Migration;
                use Illuminate\Database\Schema\Blueprint;
                use Illuminate\Support\Facades\Schema;

                return new class extends Migration
                {
                    public $withinTransaction = false;

                    public function up(): void
                    {
                        Schema::create('shelf_watch', function (Blueprint $table): void {
                            $table->string('label');
                            $table->index('label', 'labels_by_name')->online();
                        });

                        Schema::create('boxes', function (Blueprint $table): void {
                            $table->string('colour');
                        });
                    }
                };

                PHP,
        ]);

        $check = Process::timeout(85)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/shelf-watch',
            '--path='.$folder,
            '--rule=FileFunctionValidator',
        ]);

        $output = $check->output();
        $migration = 'database/migrations/2027_01_01_000000_create_shelf_watch_tables.php';

        $this->assertStringContainsString("refused\tindex public.labels_by_name in {$migration}:15", $output);
        $this->assertStringContainsString("refused\ttable public.boxes in {$migration}:18", $output);
        $this->assertStringContainsString("refused\tcolumn public.boxes.colour in {$migration}:19", $output);
        $this->assertStringNotContainsString('public.shelf_watch', $output);
        $this->assertStringContainsString('Tables · Failed', $output);
        $this->assertFalse($check->successful());
    }

    #[TimeLimit(seconds: 90, reason: 'It runs the checker with the package’s own test suite.')]
    public function test_the_tests_of_an_extension_run_queued_work_at_once_whatever_the_environment_says(): void
    {
        $folder = $this->madeUpPackage([
            'src/Jobs/MarkShelf.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Domain\ShelfWatch\Jobs;

                use Illuminate\Contracts\Queue\ShouldQueue;
                use Illuminate\Foundation\Queue\Queueable;
                use Illuminate\Support\Facades\Cache;

                /**
                 * Marks that it ran.
                 */
                final class MarkShelf implements ShouldQueue
                {
                    use Queueable;

                    public function handle(): void
                    {
                        Cache::put('shelf marked', true);
                    }
                }

                PHP,
            'tests/MarkShelfTest.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Domain\ShelfWatch\Tests;

                use Domain\ShelfWatch\Jobs\MarkShelf;
                use Illuminate\Support\Facades\Cache;
                use Tests\Support\Attributes\TestSubject;
                use Tests\Support\EngineTestCase;

                #[TestSubject(MarkShelf::class)]
                final class MarkShelfTest extends EngineTestCase
                {
                    public function test_a_queued_job_has_run(): void
                    {
                        MarkShelf::dispatch();

                        $this->assertTrue(Cache::get('shelf marked'));
                    }
                }

                PHP,
            'screenshots/drawing.png' => '<svg/>',
        ]);

        $check = Process::timeout(85)->path(base_path())->env(['QUEUE_CONNECTION' => 'null'])->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/shelf-watch',
            '--path='.$folder,
            '--rule=FileFunctionValidator',
        ]);

        $this->assertStringContainsString('PHP tests · Passed', $check->output(), $check->errorOutput());
        $this->assertStringContainsString('screenshots/drawing.png', $check->output());
        $this->assertStringContainsString('Screenshots · Failed', $check->output());
    }

    #[TimeLimit(seconds: 90, reason: 'It runs the checker with the package’s own test suite.')]
    public function test_a_test_out_of_time_stands_apart_from_one_that_failed(): void
    {
        $folder = $this->madeUpPackage(['tests/SlowShelfTest.php' => self::TEST_OUT_OF_TIME]);

        $check = Process::timeout(85)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/shelf-watch',
            '--path='.$folder,
            '--rule=FileFunctionValidator',
        ]);

        $output = $check->output();

        $this->assertStringContainsString(
            'Ran out of time · Domain\ShelfWatch\Tests\SlowShelfTest::test_a_shelf_is_watched · in setup',
            $output,
            $check->errorOutput(),
        );
        $this->assertStringContainsString('PHP tests · Ran out of time', $output);
        $this->assertStringNotContainsString('Without the time limit', $output);
        $this->assertFalse($check->successful());
    }

    #[TimeLimit(seconds: 90, reason: 'It runs the checker with the package’s own test suite.')]
    public function test_a_run_without_the_time_limit_says_it_proves_nothing_for_a_merge(): void
    {
        $folder = $this->madeUpPackage(['tests/UntimedShelfTest.php' => self::TEST_WITHOUT_ALARM]);

        $check = Process::timeout(85)->path(base_path())->run([
            PHP_BINARY,
            'tests/bin/extension.php',
            'check',
            'journal/shelf-watch',
            '--path='.$folder,
            '--rule=FileFunctionValidator',
            '--without-time-limit',
        ]);

        $output = $check->output();

        $this->assertStringContainsString('PHP tests · Passed', $output, $check->errorOutput());
        $this->assertStringContainsString('Without the time limit, this proves nothing for a merge.', $output);
    }

    public function test_every_rule_of_the_journal_judges_an_extension_or_says_why_not(): void
    {
        $folder = $this->madeUpPackage(array_fill_keys(self::ONE_OF_EACH, ''));

        $this->assertSame([], CodeValidatorRegistry::rulesJudgingNothingOf(
            $folder,
            'Domain\\ShelfWatch\\',
            DomainFileReader::extensionFiles($folder),
        ));
    }

    /**
     * An extension with one domain and these files, in a folder outside the journal.
     *
     * @param  array<string, string>  $files
     * @return string
     */
    private function madeUpPackage(array $files): string
    {
        $folder = sys_get_temp_dir().'/shelf-watch-'.Str::random(8);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        $files['composer.json'] = json_encode([
            'name' => 'journal/shelf-watch',
            'autoload' => ['psr-4' => ['Domain\\ShelfWatch\\' => 'src/']],
        ], JSON_THROW_ON_ERROR);

        $files['lang/en/shelf_watch.php'] = <<<'PHP'
            <?php

            declare(strict_types=1);

            return [
                'domain.description' => 'Watches shelves.',
                'domain.title' => 'Shelf watch',
            ];

            PHP;

        $files['src/ShelfWatchDomain.php'] = self::DOMAIN_CLASS;

        foreach ($files as $name => $code) {
            File::ensureDirectoryExists(dirname("{$folder}/{$name}"));

            File::put("{$folder}/{$name}", $code);
        }

        return (string) realpath($folder);
    }

    /**
     * A test whose preparation is stopped as the alarm would, so nothing waits.
     */
    private const string TEST_OUT_OF_TIME = <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Domain\ShelfWatch\Tests;

        use Domain\ShelfWatch\ShelfWatchDomain;
        use Tests\Support\Attributes\TestSubject;
        use Tests\Support\EngineTestCase;
        use Tests\Support\TimeLimits\Exceptions\TestTimedOut;

        #[TestSubject(ShelfWatchDomain::class)]
        final class SlowShelfTest extends EngineTestCase
        {
            protected function setUp(): void
            {
                throw TestTimedOut::preparing(self::class.'::'.$this->name(), 60);
            }

            public function test_a_shelf_is_watched(): void
            {
                $this->assertTrue(true);
            }
        }

        PHP;

    /**
     * A test that passes only when no alarm limits its time.
     */
    private const string TEST_WITHOUT_ALARM = <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Domain\ShelfWatch\Tests;

        use Domain\ShelfWatch\ShelfWatchDomain;
        use Tests\Support\Attributes\TestSubject;
        use Tests\Support\EngineTestCase;

        #[TestSubject(ShelfWatchDomain::class)]
        final class UntimedShelfTest extends EngineTestCase
        {
            public function test_no_alarm_is_set(): void
            {
                $this->assertSame(0, pcntl_alarm(0));
            }
        }

        PHP;

    /**
     * A file of every sort a package holds, so a rule that reads that sort has one to judge.
     */
    private const array ONE_OF_EACH = [
        'src/Models/Shelf.php',
        'src/Http/Controllers/ShowShelf.php',
        'tests/ShelfTest.php',
        'database/migrations/2027_01_01_000000_create_shelf_watch_table.php',
        'routes/web.php',
        'resources/js/pages/Shelf.vue',
        'resources/js/shelf.ts',
        'resources/css/shelf.css',
        'bin/watch.sh',
        'bin/watch.jq',
        'Dockerfile',
    ];

    /**
     * The domain of the made-up extension, which does nothing.
     */
    private const string DOMAIN_CLASS = <<<'PHP'
        <?php

        declare(strict_types=1);

        namespace Domain\ShelfWatch;

        use App\Engine\Domains\Attributes\Registers;
        use App\Engine\Domains\Contracts\Domain;
        use App\Engine\Domains\DependencyDeclaration;
        use App\Engine\Domains\Navigation;
        use Override;

        /**
         * Watches shelves.
         */
        #[Registers]
        final readonly class ShelfWatchDomain implements Domain
        {
            #[Override]
            public function title(): string
            {
                return __('shelf_watch.domain.title');
            }

            #[Override]
            public function description(): string
            {
                return __('shelf_watch.domain.description');
            }

            #[Override]
            public function dependencies(): DependencyDeclaration
            {
                return new DependencyDeclaration();
            }

            #[Override]
            public function listeners(): array
            {
                return [];
            }

            #[Override]
            public function migrations(): string
            {
                return dirname(__DIR__).'/database/migrations';
            }

            #[Override]
            public function routes(): array
            {
                return [];
            }

            #[Override]
            public function settings(): array
            {
                return [];
            }

            #[Override]
            public function navigation(): Navigation
            {
                return Navigation::none();
            }
        }

        PHP;
}
