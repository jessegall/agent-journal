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
 * make:resolver writes a model's target resolver where its area keeps resolvers, refuses what is no model, and on a
 * second run rewrites only the method lines at its top, keeping the resolver's own makers.
 */
#[TestsMachinery(MakeResolverCommand::class)]
final class MakeResolverCommandTest extends TestCase
{
    private const string MODEL = ActivityEntry::class;

    private const string RESOLVER = 'App\\Resolvers\\Agents\\ActivityEntryResolver';

    private const string WRITTEN = 'app/Resolvers/Agents/ActivityEntryResolver.php';

    private const string CLASS_OPENING = "class ActivityEntryResolver extends ModelResolver\n{\n";

    private const string WRITTEN_FOLDER = 'app/Resolvers/Agents';

    private const string CUSTOM_READ = 'public static function newest(): void {}';

    private const string SCOPE_METHOD = <<<'PHP'
            /**
             * @param  list<string>  $agentIds
             */
            protected static function scopeAmongAgents(array $agentIds, int $limit = 10): ScopedRecordSelection
            {
                return self::withScope(static fn ($query) => $query);
            }

        PHP;

    protected function tearDown(): void
    {
        $files = new Filesystem();
        $files->delete(base_path(self::WRITTEN));

        $folder = base_path(self::WRITTEN_FOLDER);

        if ($files->isDirectory($folder) && $files->isEmptyDirectory($folder)) {
            $files->deleteDirectory($folder);
        }

        parent::tearDown();
    }

    public function test_it_writes_the_target_resolver_of_a_model_under_its_area(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $this->assertTrue(Reflector::extendsType(self::RESOLVER, ModelResolver::class));
        $this->assertSame(ActivityEntry::class, (self::RESOLVER)::modelClass());
    }

    public function test_a_second_run_keeps_custom_reads(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        $resolver = (string) file_get_contents(base_path(self::WRITTEN));
        $customRead = self::CLASS_OPENING.'    '.self::CUSTOM_READ."\n\n";
        $withCustomRead = str_replace(self::CLASS_OPENING, $customRead, $resolver);
        file_put_contents(base_path(self::WRITTEN), $withCustomRead);

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $this->assertSame($withCustomRead, file_get_contents(base_path(self::WRITTEN)));
    }

    public function test_each_scope_method_gets_its_method_line_with_its_parameters(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        $resolver = (string) file_get_contents(base_path(self::WRITTEN));
        $withScope = str_replace(self::CLASS_OPENING, self::CLASS_OPENING.self::SCOPE_METHOD, $resolver);
        file_put_contents(base_path(self::WRITTEN), $withScope);

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $written = (string) file_get_contents(base_path(self::WRITTEN));
        $tag = '@method ScopedRecordSelection amongAgents(list $agentIds, int $limit = 10)';
        $this->assertStringContainsString($tag, $written);
    }

    public function test_it_refuses_a_class_that_is_no_model(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::class])->assertFailed();

        $this->assertFileDoesNotExist(base_path(self::WRITTEN));
    }
}
