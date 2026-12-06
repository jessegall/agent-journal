<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Agents\Models\ActivityEntry;
use App\Console\Commands\MakeResolverCommand;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\ModelResolver;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * make:resolver writes a model's subject resolver and its generated makers trait where its area keeps resolvers,
 * refuses what is no model, and on a second run rewrites only the trait, keeping the resolver's own makers.
 */
#[TestsMachinery(MakeResolverCommand::class)]
final class MakeResolverCommandTest extends TestCase
{
    private const string MODEL = ActivityEntry::class;

    private const string RESOLVER = 'App\\Resolvers\\Agents\\ActivityEntryResolver';

    private const string WRITTEN = 'app/Resolvers/Agents/ActivityEntryResolver.php';

    private const string WRITTEN_MAKERS = 'app/Resolvers/Agents/Generated/ActivityEntryResolverMakers.php';

    private const string WRITTEN_FOLDER = 'app/Resolvers/Agents';

    private const string CUSTOM_READ = 'public static function newest(): void {}';

    private const string SCOPE_MAKER = <<<'PHP'
            /**
             * @param  list<string>  $agentIds
             */
            protected static function scopeAmongAgents(array $agentIds, int $limit = 10): ScopedRecords
            {
                return self::withScope(static fn ($query) => $query);
            }

        PHP;

    protected function tearDown(): void
    {
        $files = new Filesystem();
        $files->delete(base_path(self::WRITTEN));
        $files->delete(base_path(self::WRITTEN_MAKERS));

        $folder = base_path(self::WRITTEN_FOLDER);

        if ($files->isDirectory($folder) && $files->isEmptyDirectory($folder)) {
            $files->deleteDirectory($folder);
        }

        parent::tearDown();
    }

    public function test_it_writes_the_subject_resolver_of_a_model_under_its_area(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $this->assertTrue(Reflector::extendsType(self::RESOLVER, ModelResolver::class));
        $this->assertSame(ActivityEntry::class, (self::RESOLVER)::modelClass());
    }

    public function test_a_second_run_rewrites_only_the_generated_trait_and_keeps_custom_reads(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        $resolver = (string) file_get_contents(base_path(self::WRITTEN));
        $withCustomRead = str_replace("    use ActivityEntryResolverMakers;\n", "    use ActivityEntryResolverMakers;\n\n    ".self::CUSTOM_READ."\n", $resolver);
        file_put_contents(base_path(self::WRITTEN), $withCustomRead);
        file_put_contents(base_path(self::WRITTEN_MAKERS), 'stale');

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $this->assertSame($withCustomRead, file_get_contents(base_path(self::WRITTEN)));
        $this->assertMatchesRegularExpression('/^trait\sActivityEntryResolverMakers$/m', (string) file_get_contents(base_path(self::WRITTEN_MAKERS)));
    }

    public function test_each_scope_maker_gets_its_method_line_with_its_documented_parameter_types(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        $resolver = (string) file_get_contents(base_path(self::WRITTEN));
        $withScope = str_replace("    use ActivityEntryResolverMakers;\n", "    use ActivityEntryResolverMakers;\n\n".self::SCOPE_MAKER, $resolver);
        file_put_contents(base_path(self::WRITTEN), $withScope);

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $written = (string) file_get_contents(base_path(self::WRITTEN));
        $this->assertMatchesRegularExpression('/^ \* @method static ScopedRecords<ActivityEntry, .*> amongAgents\(list<string> \$agentIds, int \$limit = 10\)$/m', $written);
    }

    public function test_an_existing_resolver_without_its_makers_gets_the_trait_and_nothing_else(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        $resolver = (string) file_get_contents(base_path(self::WRITTEN));
        $withoutTrait = str_replace(["    /**\n     * @use ActivityEntryResolverMakers<T>\n     */\n    use ActivityEntryResolverMakers;\n", "use App\\Resolvers\\Agents\\Generated\\ActivityEntryResolverMakers;\n"], '', $resolver);
        file_put_contents(base_path(self::WRITTEN), $withoutTrait);

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $this->assertMatchesRegularExpression('/^\s+use\sActivityEntryResolverMakers;$/m', (string) file_get_contents(base_path(self::WRITTEN)));
    }

    public function test_it_refuses_a_class_that_is_no_model(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::class])->assertFailed();

        $this->assertFileDoesNotExist(base_path(self::WRITTEN));
    }
}
