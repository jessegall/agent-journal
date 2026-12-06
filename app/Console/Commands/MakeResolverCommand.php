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
 * Writes a model's subject resolver from the resolver stub: the abstract <Model>Resolver with every way of reading its
 * records, its result types and its four makers, ready for a subject's own rules to be added.
 */
final class MakeResolverCommand extends Command
{
    private const string STUB = 'stubs/resolver.stub';

    private const string DOMAIN_PREFIX = 'Domain\\';

    protected $signature = 'make:resolver {model : The model class, such as App\Access\Models\User}'
        .' {--force : Write over a resolver that already exists}';

    protected $description = 'Write the subject resolver of a model';

    public function handle(FileService $files): int
    {
        $model = ltrim((string) $this->argument('model'), '\\');

        if (! Reflector::extendsType($model, Model::class)) {
            $this->error("{$model} is no model class.");

            return self::FAILURE;
        }

        $path = FilePath::in(RootFolder::Project, $this->pathOf($model));

        if ($files->exists($path) && ! $this->option('force')) {
            $this->error("{$this->pathOf($model)} already exists; --force writes over it.");

            return self::FAILURE;
        }

        $files->makeFolder($path->parent(), Permissions::Shared);
        $files->write($path, $this->resolverOf($files, $model));
        $this->info("Wrote {$this->pathOf($model)}.");

        return self::SUCCESS;
    }

    /**
     * The stub with the model's names in it.
     *
     * @param  class-string  $model
     */
    private function resolverOf(FileService $files, string $model): string
    {
        $stub = $files->read(FilePath::in(RootFolder::Project, self::STUB));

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
}
