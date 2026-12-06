<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permissions;
use App\Support\Files\Enums\RootFolder;
use App\Support\Reflection\Reflector;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Writes a model's subject resolver: the generated Generated/<Model>ResolverMakers trait with every standard maker,
 * rewritten on each run, and the <Model>Resolver that uses it, written once and then left to its own makers.
 */
final class MakeResolverCommand extends Command
{
    private const string STUB = 'stubs/resolver.stub';

    private const string MAKERS_STUB = 'stubs/resolver-makers.stub';

    private const string DOMAIN_PREFIX = 'Domain\\';

    protected $signature = 'make:resolver {model : The model class, such as App\Access\Models\User}';

    protected $description = 'Write the subject resolver of a model';

    public function handle(FileService $files): int
    {
        $model = ltrim((string) $this->argument('model'), '\\');

        if (! Reflector::extendsType($model, Model::class)) {
            $this->error("{$model} is no model class.");

            return self::FAILURE;
        }

        $this->writeMakers($files, $model);
        $this->writeResolver($files, $model);

        return self::SUCCESS;
    }

    /**
     * Writes the model's generated makers trait anew.
     *
     * @param  class-string  $model
     */
    private function writeMakers(FileService $files, string $model): void
    {
        $makersPath = FilePath::in(RootFolder::Project, $this->makersPathOf($model));
        $files->makeFolder($makersPath->parent(), Permissions::Shared);
        $files->write($makersPath, $this->fromStub($files, self::MAKERS_STUB, $model));
        $this->info("Wrote {$this->makersPathOf($model)}.");
    }

    /**
     * Writes the model's resolver from its stub, or keeps the one there and has it use its makers.
     *
     * @param  class-string  $model
     */
    private function writeResolver(FileService $files, string $model): void
    {
        $path = FilePath::in(RootFolder::Project, $this->pathOf($model));

        if ($files->exists($path)) {
            $files->write($path, $this->withMakers($files->read($path), $model));
            $this->info("Kept {$this->pathOf($model)}, using its makers.");

            return;
        }

        $files->write($path, $this->fromStub($files, self::STUB, $model));
        $this->info("Wrote {$this->pathOf($model)}.");
    }

    /**
     * A stub with the model's names in it.
     *
     * @param  class-string  $model
     */
    private function fromStub(FileService $files, string $path, string $model): string
    {
        $stub = $files->read(FilePath::in(RootFolder::Project, $path));

        $names = [
            '{{ namespace }}' => $this->namespaceOf($model),
            '{{ modelClass }}' => $model,
            '{{ model }}' => class_basename($model),
        ];

        return strtr($stub, $names);
    }

    /**
     * Where a model's resolver lives: a domain's in its own Resolvers folder, a core model's in App\Resolvers under
     * the area the model belongs to.
     */
    private function namespaceOf(string $model): string
    {
        $area = Str::before(Str::after($model, '\\'), '\\');

        if (str_starts_with($model, self::DOMAIN_PREFIX)) {
            return self::DOMAIN_PREFIX.$area.'\\Resolvers';
        }

        return 'App\\Resolvers\\'.$area;
    }

    private function pathOf(string $model): string
    {
        $namespace = $this->namespaceOf($model);
        $file = class_basename($model).'Resolver.php';

        if (str_starts_with($model, self::DOMAIN_PREFIX)) {
            $area = Str::before(Str::after($namespace, self::DOMAIN_PREFIX), '\\');

            return "domain/{$area}/src/Resolvers/{$file}";
        }

        $folder = str_replace('\\', '/', Str::after($namespace, 'App\\'));

        return "app/{$folder}/{$file}";
    }

    private function makersPathOf(string $model): string
    {
        $folder = Str::beforeLast($this->pathOf($model), '/');
        $file = class_basename($model).'ResolverMakers.php';

        return "{$folder}/Generated/{$file}";
    }

    /**
     * The existing resolver with its generated makers trait in use; a resolver that already uses it is left as it is.
     *
     * @param  class-string  $model
     */
    private function withMakers(string $resolver, string $model): string
    {
        $trait = class_basename($model).'ResolverMakers';

        if (str_contains($resolver, "use {$trait};")) {
            return $resolver;
        }

        $import = "use {$this->namespaceOf($model)}\\Generated\\{$trait};";
        $useLine = "    /**\n     * @use {$trait}<T>\n     */\n    use {$trait};\n";
        $imported = Str::replaceFirst("\nuse ", "\n{$import}\nuse ", $resolver);
        $opening = Str::after($imported, 'Resolver extends ModelResolver');
        $braceAt = strlen($imported) - strlen($opening) + (int) strpos($opening, "{\n") + 2;

        return substr($imported, 0, $braceAt).$useLine.substr($imported, $braceAt);
    }
}
