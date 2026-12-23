<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Domains\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\DomainSwitches\SwitchedOffDomainReader;
use App\Engine\Records\Commands\CreateLink\CreateLinkCommand;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Engine\Reflection\Reflector;
use App\Engine\Sessions\Contracts\RunSubjectResolver;
use App\Engine\States\Attributes\State;
use App\Http\Pages\Login\LoginPage;
use App\Mcp\Exceptions\ToolNameConflict;
use Illuminate\Filesystem\Filesystem;
use Laravel\Mcp\Server\Attributes\Name;
use Psr\Log\NullLogger;
use Tests\Engine\Fixtures\BookendsDomain;
use Tests\Engine\Fixtures\BookendTool;
use Tests\Engine\Fixtures\BoxedBookendTool;
use Tests\Engine\Fixtures\BoxLabelsDomain;
use Tests\Engine\Fixtures\BoxRunSubjectResolver;
use Tests\Engine\Fixtures\TestDomain;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(Journal::class)]
final class JournalTest extends EngineTestCase
{
    /**
     * The no core domains.
     */
    private const string NO_CORE_DOMAINS = __DIR__.'/Fixtures/NoCoreDomains';

    public function test_the_extensions_of_an_interface_come_from_the_domains_that_run(): void
    {
        $resolvers = $this->journalOf(TestDomain::class, BoxLabelsDomain::class)
            ->extensions()
            ->implementing(RunSubjectResolver::class);

        $this->assertSame([BoxRunSubjectResolver::class], $resolvers->names());
        $this->assertContainsOnlyInstancesOf(BoxRunSubjectResolver::class, $resolvers->make());
    }

    public function test_a_domain_that_does_not_run_brings_nothing(): void
    {
        $journal = $this->journalOf(BoxLabelsDomain::class);

        $this->assertSame([JournalClass::ENGINE], self::ownersOf($journal->classes()));
        $this->assertSame([JournalClass::ENGINE], self::ownersOf($journal->models()));
    }

    public function test_a_class_that_needs_an_optional_domain_is_left_out_while_that_domain_is_off(): void
    {
        $without = $this->journalOf(BookendsDomain::class)->tools();
        $with = $this->journalOf(BookendsDomain::class, TestDomain::class)->tools();

        $this->assertSame([BookendTool::class], $without->ownedBy([BookendsDomain::class])->names());
        $this->assertContains(BoxedBookendTool::class, $with->names());
    }

    public function test_a_class_is_found_by_its_attribute_with_the_values_written_on_it(): void
    {
        $states = $this->journalOf(TestDomain::class)->states()->withAttribute(State::class);

        $names = array_map(
            static fn (JournalClass $state): string => $state->attribute(State::class)->name,
            $states->all(),
        );

        $this->assertContains('boxes.root', $names);
        $this->assertSame([], $this->journalOf(TestDomain::class)->models()->withAttribute(State::class)->all());
    }

    public function test_the_classes_of_one_owner_are_kept_with_the_owner_that_names_them(): void
    {
        $tools = $this->journalOf(BookendsDomain::class, TestDomain::class)->tools();

        $this->assertSame([BookendsDomain::class], self::ownersOf($tools->ownedBy([BookendsDomain::class])));
        $this->assertSame([], $tools->ownedBy([])->names());
    }

    public function test_the_journal_s_own_classes_come_first_whichever_domains_run(): void
    {
        $alone = $this->journalOf();
        $tools = $this->journalOf(BookendsDomain::class)->tools();

        $this->assertContains(CreateLinkCommand::class, $alone->commands()->names());
        $this->assertContains(LoginPage::class, $alone->pages()->names());
        $this->assertSame([], $alone->domains()->names());
        $this->assertSame([JournalClass::ENGINE, BookendsDomain::class], self::ownersOf($tools));
    }

    public function test_a_model_keeps_the_name_of_its_record_type(): void
    {
        $journal = $this->journalOf(TestDomain::class);
        $types = array_map(
            static fn (JournalClass $model): string => $model->recordType->get(),
            $journal->models()->all(),
        );

        $this->assertSame($types, array_keys(array_combine($types, $journal->models()->names())));
        $this->assertContains('box', $types);
        $this->assertTrue($journal->tools()->first()->get()->recordType->isEmpty());
    }

    public function test_a_class_is_found_by_the_key_on_it_before_any_is_made(): void
    {
        $tools = $this->journalOf(BookendsDomain::class)->tools();
        $keyed = $tools->keyedBy(Name::class, 'value', ToolNameConflict::twoTools(...));

        $name = Reflector::of(BookendTool::class)->attribute(Name::class)->value;

        $this->assertSame(BookendTool::class, $keyed[$name]->name);
        $this->assertSame([BookendTool::class], $tools->groupedBy(Name::class, 'value')[$name]->names());
    }

    public function test_a_key_two_classes_share_is_refused_with_both_named(): void
    {
        $tool = new JournalClass(BookendTool::class, BookendsDomain::class);

        $exception = ToolNameConflict::twoTools(
            $tool->attribute(Name::class)->value,
            BookendTool::class,
            BookendTool::class,
        );

        $this->expectExceptionObject($exception);

        new ClassSelection([$tool, $tool])->keyedBy(Name::class, 'value', ToolNameConflict::twoTools(...));
    }

    /**
     * Each owner that names a class of the selection, once.
     *
     * @param  ClassSelection<object>  $selection
     * @return list<string>
     */
    private static function ownersOf(ClassSelection $selection): array
    {
        return array_values(array_unique(array_column($selection->all(), 'owner')));
    }

    /**
     * The journal with these domains alone.
     *
     * @param  class-string<Domain>  ...$domains
     * @return Journal
     */
    private function journalOf(string ...$domains): Journal
    {
        $registry = new DomainRegistry(
            array_values($domains),
            new Filesystem(),
            self::NO_CORE_DOMAINS,
            $this->app->make(ReflectorFactory::class),
            $this->app->make(SwitchedOffDomainReader::class),
            new NullLogger(),
        );

        return new Journal($registry, $this->app->make(ReflectorFactory::class));
    }
}
