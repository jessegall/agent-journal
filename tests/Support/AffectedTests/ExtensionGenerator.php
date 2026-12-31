<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Str;
use ReflectionClass;
use RuntimeException;
use Spatie\TypeScriptTransformer\TransformedProviders\TransformerProvider;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfig;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Process\Process;
use Tools\ModelDocs\ModelDocumentsCommand;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\Refactorer;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * Writes the derived files that belong to one extension.
 */
final readonly class ExtensionGenerator
{
    /**
     * The generators that a model needs to load: its relation traits and its Resource.
     */
    private const array BEFORE_DOCS = ['relation-api', 'resource-stubs'];

    /**
     * The generators that only change files in the tree they receive, run once the models are documented.
     */
    private const array TOOLS = ['data-builder', 'resource-shapes', 'language-files'];

    public function __construct(private Application $app, private ExtensionPackage $package) {}

    /**
     * Writes model docblocks, generated PHP, language files and the extension's screen type module.
     */
    public function run(): int
    {
        $kernel = $this->app->make(Kernel::class);
        $written = $this->runTools(self::BEFORE_DOCS);

        $this->assertTablesExist();

        $this->writeModelDocs($kernel);

        $written = [...$written, ...$this->runTools(self::TOOLS)];

        fwrite(STDOUT, count($written)." extension files written.\n");

        if ($this->layOut([...$written, ...$this->modelFiles()]) !== 0) {
            return 1;
        }

        return $this->writeScreenTypes();
    }

    /**
     * Writes the extension's screen types with the journal's TypeScript transformer.
     */
    public function writeScreenTypes(): int
    {
        return $this->writeTypeModule($this->app->make(Kernel::class), $this->app->make(Filesystem::class));
    }

    /**
     * Whether the journal already has the extension's generated type module.
     */
    public function hasScreenTypes(): bool
    {
        return array_all(
            $this->package->typeModules(),
            fn (string $module): bool => is_file($this->app->resourcePath("js/{$module}/index.ts")),
        );
    }

    /**
     * Runs the named generators on the package's files and gives the paths they wrote.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function runTools(array $names): array
    {
        $tools = array_map(fn (string $name) => $this->app->make(RefactorToolRegistry::classOf($name)), $names);

        return new Refactorer($this->app)->run($tools, $this->package->tree(), new Committer(true));
    }

    /**
     * Lays out the written PHP files with the journal's Pint profile, so its check takes them as they are.
     *
     * @param  list<string>  $files
     * @return int
     */
    private function layOut(array $files): int
    {
        $php = array_values(array_unique(array_filter(
            $files,
            static fn (string $file): bool => str_ends_with($file, '.php') && is_file($file),
        )));

        if ($php === []) {
            return 0;
        }

        $pint = new Process([PHP_BINARY, 'vendor/bin/pint', '--format', 'agent', ...$php], $this->app->basePath());

        $pint->setTimeout(null);

        return $pint->run(static function (string $stream, string $output): void {
            fwrite($stream === Process::ERR ? STDERR : STDOUT, $output);
        });
    }

    /**
     * The files of the package's models, which the documentation command wrote.
     *
     * @return list<string>
     */
    private function modelFiles(): array
    {
        return array_merge([], ...array_map(
            static fn (string $folder): array => glob("{$folder}/Models/*.php") ?: [],
            array_values($this->package->sourceFolders()),
        ));
    }

    /**
     * Refuses a model whose table is not there, which the documentation would leave without its columns.
     */
    private function assertTablesExist(): void
    {
        $schema = $this->app->make('db')->connection()->getSchemaBuilder();
        $missing = [];

        foreach ($this->package->sourceFolders() as $namespace => $folder) {
            foreach (glob("{$folder}/Models/*.php") ?: [] as $file) {
                $class = "{$namespace}Models\\".basename($file, '.php');

                if (! is_subclass_of($class, Model::class) || new ReflectionClass($class)->isAbstract()) {
                    continue;
                }

                $table = new $class()->getTable();

                if (! $schema->hasTable($table)) {
                    $missing[] = "{$table} of {$class}";
                }
            }
        }

        if ($missing !== []) {
            $tables = implode(', ', $missing);

            throw new RuntimeException("The table {$tables} is not there. Run the migrations first: php artisan migrate");
        }
    }

    /**
     * Runs the model documentation command for the package's model directory.
     */
    private function writeModelDocs(Kernel $kernel): void
    {
        $models = array_values(array_filter(
            array_map(
                static fn (string $folder): string => "{$folder}/Models",
                array_values($this->package->sourceFolders()),
            ),
            is_dir(...),
        ));

        if ($models === []) {
            return;
        }

        $this->app->bind(ModelsCommand::class, ModelDocumentsCommand::class);

        $this->app['config']->set('ide-helper.model_locations', []);

        $arguments = [
            '--dir' => $models,
            '--write' => true,
            '--reset' => true,
            '--no-interaction' => true,
        ];

        if ($kernel->call('ide-helper:models', $arguments, new ConsoleOutput()) !== 0) {
            throw new RuntimeException('Could not generate the extension model documentation.');
        }
    }

    /**
     * Transforms the package in a temporary directory, then publishes only its generated type module.
     */
    private function writeTypeModule(Kernel $kernel, Filesystem $files): int
    {
        $existing = $this->app->make(TypeScriptTransformerConfig::class);
        $staging = sys_get_temp_dir().'/journal-extension-types-'.Str::random(16);

        $files->makeDirectory($staging, 0700, true);

        try {
            $config = $this->typeConfig($existing, $staging);

            $this->app->instance(TypeScriptTransformerConfig::class, $config);

            $status = $kernel->call('typescript:transform', [], new ConsoleOutput());

            if ($status === 0) {
                $this->publishTypeModule($files, $staging);
            }

            return $status;
        } finally {
            $this->app->instance(TypeScriptTransformerConfig::class, $existing);

            $files->deleteDirectory($staging);
        }
    }

    /**
     * The same transformations with only the extension as a source.
     */
    private function typeConfig(TypeScriptTransformerConfig $existing, string $staging): TypeScriptTransformerConfig
    {
        $sources = array_values($this->package->sourceFolders());
        $source = new TransformerProvider($existing->transformers, $sources);
        $generated = $this->app->resourcePath('js/generated/types');
        $imports = new ExtensionTypeProvider($source, $this->app->make(Filesystem::class), $generated);

        return new TypeScriptTransformerConfig(
            outputDirectory: $staging,
            transformedProviders: [$imports],
            typesWriter: $existing->typesWriter,
            formatter: $existing->formatter,
            providedVisitorClosures: $existing->providedVisitorClosures,
            connectedVisitorClosures: $existing->connectedVisitorClosures,
            transformers: $existing->transformers,
            configPaths: $existing->configPaths,
            generateManifest: false,
        );
    }

    /**
     * Copies the extension's module to the journal's generated type imports.
     */
    private function publishTypeModule(Filesystem $files, string $staging): void
    {
        foreach ($this->package->typeModules() as $module) {
            $source = $staging.'/'.$module;

            if (is_dir($source) && ! $files->copyDirectory($source, $this->app->resourcePath('js/'.$module))) {
                throw new RuntimeException('Could not copy the extension type module.');
            }
        }
    }
}
