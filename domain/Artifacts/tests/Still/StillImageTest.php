<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Still;

use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\SharedBuildFiles;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PhpToken;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionFunction;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Artifacts/still.Dockerfile')]
final class StillImageTest extends EngineTestCase
{
    private const string SCREEN = '<style>@media (min-width:1px){.a:hover{color:red}}</style>'
        .'<main class="a" id="top"><p>Orders</p><svg viewBox="0 0 1 1"><path d="M0 0"/></svg><a href="#top">Up</a></main>';

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/still-image-'.Str::random(8);

        $this->layImage();

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->root));
    }

    #[TestWith(['write'])]
    #[TestWith(['release'])]
    #[TestWith(['play'])]
    public function test_each_program_writes_a_screen_with_only_the_files_of_its_image(string $program): void
    {
        $script = Str::replace(
            ["'/in/", '"/out/', "'/out/"],
            ["'{$this->root}/in/", "\"{$this->root}/out/", "'{$this->root}/out/"],
            File::get("{$this->root}/still/{$program}.php"),
        );

        File::put("{$this->root}/still/{$program}.php", $script);

        Process::run([PHP_BINARY, "{$this->root}/still/{$program}.php", '1'])->throw();

        $this->assertStringContainsString('Orders', File::get("{$this->root}/out/1.html"));
    }

    public function test_a_screen_started_after_the_time_for_all_of_them_is_not_drawn(): void
    {
        $script = Str::replace(
            ["'/in/", '"/out/', "'/out/"],
            ["'{$this->root}/in/", "\"{$this->root}/out/", "'{$this->root}/out/"],
            File::get("{$this->root}/still/write.php"),
        );

        File::put("{$this->root}/still/write.php", $script);

        Process::env(['DEADLINE' => '1'])->run([PHP_BINARY, "{$this->root}/still/write.php", '1'])->throw();

        $this->assertSame('{"reason":"took_too_long"}', File::get("{$this->root}/out/1.json"));
        $this->assertFileDoesNotExist("{$this->root}/out/1.html");
    }

    public function test_a_writer_names_no_class_and_calls_no_function_its_image_does_not_have(): void
    {
        $shared = $this->shared();
        $missing = [];

        foreach (['Still', 'Release'] as $folder) {
            foreach (File::files(base_path("domain/Artifacts/src/{$folder}")) as $file) {
                foreach ($this->foreignNamesIn(File::get($file->getPathname())) as $name) {
                    $path = str_replace('\\', '/', lcfirst($name));

                    if (! array_key_exists("shared/{$path}.php", $shared)) {
                        $missing[] = "{$file->getFilename()}: {$name}";
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }

    /**
     * The classes from outside the artifacts and the functions PHP itself does not have, as the source names them.
     *
     * @param  string  $source
     * @return list<string>
     */
    private function foreignNamesIn(string $source): array
    {
        $names = [];
        $tokens = array_values(array_filter(
            PhpToken::tokenize($source),
            static fn (PhpToken $token): bool => ! $token->isIgnorable(),
        ));

        foreach ($tokens as $at => $token) {
            if ($token->is(T_NAME_QUALIFIED) && preg_match('/^(App|Illuminate|Spatie|Symfony)\\\\/', $token->text) === 1) {
                $names[] = $token->text;
            }

            $isCalled = $token->is(T_STRING) && ($tokens[$at + 1] ?? $token)->is('(')
                && ! $tokens[$at - 1]->is([T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_ATTRIBUTE]);

            if ($isCalled && function_exists($token->text) && ! new ReflectionFunction($token->text)->isInternal()) {
                $names[] = $token->text;
            }
        }

        return $names;
    }

    /**
     * The files of the image as its Dockerfile puts them, and a run of one screen.
     */
    private function layImage(): void
    {
        foreach (["{$this->root}/still/src", "{$this->root}/in", "{$this->root}/out"] as $folder) {
            File::ensureDirectoryExists($folder);
        }

        File::copyDirectory(base_path('domain/Artifacts/src/Still'), "{$this->root}/still/src");
        File::copyDirectory(base_path('domain/Artifacts/src/Release'), "{$this->root}/still/src");
        File::copyDirectory(base_path('domain/Artifacts/resources/still'), "{$this->root}/still");

        foreach ($this->shared() as $name => $path) {
            File::ensureDirectoryExists(dirname("{$this->root}/still/{$name}"));

            File::copy($path, "{$this->root}/still/{$name}");
        }

        File::put("{$this->root}/in/screen.html", self::SCREEN);

        File::put("{$this->root}/in/screens.json", (string) json_encode([
            'screens' => [[
                'name' => 'Orders',
                'file' => 'screen.html',
                'width' => 1280,
                'height' => 800,
                'flows' => false,
            ]],
            'styles' => [],
            'parts' => [],
            'fonts' => [],
        ]));
    }

    /**
     * @return array<string, string>
     */
    private function shared(): array
    {
        $image = new DockerImage('journal-still-screens', base_path('domain/Artifacts/still.Dockerfile'));

        return SharedBuildFiles::namedIn(File::get($image->dockerfile()));
    }
}
