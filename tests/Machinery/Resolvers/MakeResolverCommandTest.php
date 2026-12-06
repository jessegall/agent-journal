<?php

declare(strict_types=1);

namespace Tests\Machinery\Resolvers;

use App\Console\Commands\MakeResolverCommand;
use App\Http\Models\RequestLogEntry;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\ModelResolver;
use Illuminate\Filesystem\Filesystem;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

/**
 * make:resolver writes a model's subject resolver where its area keeps resolvers, refuses what is no model, and never
 * writes over a resolver unless told to.
 */
#[TestsMachinery(MakeResolverCommand::class)]
final class MakeResolverCommandTest extends TestCase
{
    private const string MODEL = RequestLogEntry::class;

    private const string RESOLVER = 'App\\Resolvers\\Http\\RequestLogEntryResolver';

    private const string WRITTEN = 'app/Resolvers/Http/RequestLogEntryResolver.php';

    private const string WRITTEN_FOLDER = 'app/Resolvers/Http';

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

    public function test_it_writes_the_subject_resolver_of_a_model_under_its_area(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();

        $this->assertTrue(Reflector::extendsType(self::RESOLVER, ModelResolver::class));
        $this->assertSame(RequestLogEntry::class, (self::RESOLVER)::modelClass());
    }

    public function test_it_keeps_an_existing_resolver_unless_forced(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertSuccessful();
        file_put_contents(base_path(self::WRITTEN), 'kept');

        $this->mockArtisan('make:resolver', ['model' => self::MODEL])->assertFailed();
        $this->assertSame('kept', file_get_contents(base_path(self::WRITTEN)));

        $this->mockArtisan('make:resolver', ['model' => self::MODEL, '--force' => true])->assertSuccessful();
        $this->assertNotSame('kept', file_get_contents(base_path(self::WRITTEN)));
    }

    public function test_it_refuses_a_class_that_is_no_model(): void
    {
        $this->mockArtisan('make:resolver', ['model' => self::class])->assertFailed();

        $this->assertFileDoesNotExist(base_path(self::WRITTEN));
    }
}
