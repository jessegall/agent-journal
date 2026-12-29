<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\TypeScriptTransformer\TransformedProviders\TransformerProvider;
use Spatie\TypeScriptTransformer\TypeScriptTransformerConfig;
use Symfony\Component\Console\Output\ConsoleOutput;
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
     * The journal's generators that only change files in the tree they receive.
     */
    private const array TOOLS = ['relation-api', 'data-builder', 'resource-shapes', 'language-files'];

    public function __construct(private Application $app, private ExtensionPackage $package) {}

    /**
     * Writes model docblocks, generated PHP, language files and the extension's screen type module.
     */
    public function run(): int
    {
        $kernel = $this->app->make(Kernel::class);
        $this->writeModelDocs($kernel);

        $tree = $this->package->tree();
        $tools = array_map(fn (string $name) => $this->app->make(RefactorToolRegistry::classOf($name)), self::TOOLS);
        $written = new Refactorer($this->app)->run($tools, $tree, new Committer(true));
        fwrite(STDOUT, count($written)." extension files written.\n");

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
        $provider = new TransformerProvider($existing->transformers, $sources);
        $generated = $this->app->resourcePath('js/generated/types');
        $imports = new ExtensionTypeProvider($provider, $this->app->make(Filesystem::class), $generated);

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
