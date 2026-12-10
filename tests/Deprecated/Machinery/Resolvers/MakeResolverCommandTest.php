<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Agents\Models\ActivityEntry;
use App\Agents\Models\AgentSession;
use App\Deprecated\Console\Commands\MakeResolverCommand;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\ModelResolver;
use Illuminate\Filesystem\Filesystem;
use Tests\Fixtures\ModelReads\Models\NoteLine;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * make:resolver writes a root model's resolver where its area keeps resolvers, once; it refuses what is no model, a
 * child, and a model that already has a resolver, and writes no file then.
 */
#[TestsMachinery(MakeResolverCommand::class)]
final class MakeResolverCommandTest extends TestCase
{
    private const string MODEL = ActivityEntry::class;

    private const string RESOLVER = 'App\\Resolvers\\Agents\\ActivityEntryResolver';

    private const string WRITTEN = 'app/Resolvers/Agents/ActivityEntryResolver.php';

    private const string CLASS_OPENING = "class ActivityEntryResolver extends ModelResolver\n{\n";

    private const string WRITTEN_IDE_SUPPORT = 'app/Resolvers/Agents/Concerns/ActivityEntryResolverIdeSupport.php';

    private const string WRITTEN_FOLDER = 'app/Resolvers/Agents';

    private const string SESSION_RESOLVER = 'app/Deprecated/Resolvers/Agents/AgentSessionResolver.php';

    private const string CHILD_RESOLVER = 'tests/Deprecated/Fixtures/ModelReads/Models/NoteLineResolver.php';

    private const string CUSTOM_READ = 'public static function newest(): void {}';

    protected function tearDown(): void
    {
        $files = new Filesystem();
        $files->delete([base_path(self::WRITTEN), base_path(self::WRITTEN_IDE_SUPPORT)]);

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
        $this->assertFileExists(base_path(self::WRITTEN_IDE_SUPPORT));
    }

    public function test_a_second_run_is_refused_and_keeps_the_resolver_as_it_is(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        $resolver = (string) file_get_contents(base_path(self::WRITTEN));
        $customRead = self::CLASS_OPENING.'    '.self::CUSTOM_READ."\n\n";
        $withCustomRead = str_replace(self::CLASS_OPENING, $customRead, $resolver);
        file_put_contents(base_path(self::WRITTEN), $withCustomRead);

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertFailed();

        $this->assertSame($withCustomRead, file_get_contents(base_path(self::WRITTEN)));
    }

    public function test_it_refuses_a_root_that_already_has_a_resolver(): void
    {
        $resolver = file_get_contents(base_path(self::SESSION_RESOLVER));

        $this->mockArtisan('make:resolver', ['model' => AgentSession::class])->assertFailed();

        $this->assertSame($resolver, file_get_contents(base_path(self::SESSION_RESOLVER)));
    }

    public function test_it_refuses_a_model_that_is_no_root(): void
    {
        $this->mockArtisan('make:resolver', ['model' => NoteLine::class])->assertFailed();

        $this->assertFileDoesNotExist(base_path(self::CHILD_RESOLVER));
    }

    public function test_it_refuses_a_class_that_is_no_model(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::class])->assertFailed();

        $this->assertFileDoesNotExist(base_path(self::WRITTEN));
    }
}
