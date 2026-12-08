<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Support\Contracts\RootModel;
use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\ProjectCode;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\ModelResolver;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Writes a model's target resolver from its stub, once, and then leaves it to its own makers.
 */
final class MakeResolverCommand extends Command
{
    private const string STUB = 'stubs/resolver.stub';

    private const string DOMAIN_PREFIX = 'Domain\\';

    protected $signature = 'make:resolver {model : The model class, such as App\Access\Models\User}';

    protected $description = 'Write the target resolver of a model';

    public function handle(FileService $files): int
    {
        $model = ltrim((string) $this->argument('model'), '\\');

        if (! Reflector::extendsType($model, Model::class)) {
            $this->error("{$model} is no model class.");

            return self::FAILURE;
        }

        if (! Reflector::extendsType($model, RootModel::class)) {
            $this->error("{$model} is no root model: a child is read through its root's relationships.");

            return self::FAILURE;
        }

        $existing = $this->resolverOf($files, $model);

        if ($existing->isDefined()) {
            $this->error("{$model} already has its resolver {$existing->get()}.");

            return self::FAILURE;
        }

        $this->writeResolver($files, $model);

        return self::SUCCESS;
    }

    /**
     * The resolver the model already has: the file where this command writes it, or any resolver of its area whose
     * model it is.
     *
     * @param  class-string  $model
     * @return Option<string>
     */
    private function resolverOf(FileService $files, string $model): Option
    {
        $path = $this->pathOf($model);

        if ($files->exists(FilePath::in(RootFolder::Project, $path))) {
            return Some::create($path);
        }

        $resolvers = ProjectCode::in($this->resolverFoldersOf($model), ModelResolver::class);

        $existing = Arr::first($resolvers, static fn (string $resolver) => self::reads($resolver, $model));

        return Option::fromValue($existing);
    }

    /**
     * The folders where the model's area keeps its resolvers: its domain's, or core's.
     *
     * @param  class-string  $model
     */
    private function resolverFoldersOf(string $model): string
    {
        $resolverFile = $this->pathOf($model);
        $folder = dirname($resolverFile);

        if ($this->isDomainModel($model)) {
            return base_path($folder);
        }

        return app_path('Resolvers/*');
    }

    /**
     * Whether the resolver class reads records of the model.
     *
     * @param  class-string  $model
     */
    private static function reads(string $resolver, string $model): bool
    {
        return ! Reflector::of($resolver)->isAbstract() && $resolver::modelClass() === $model;
    }

    /**
     * Writes the model's resolver from its stub.
     *
     * @param  class-string  $model
     */
    private function writeResolver(FileService $files, string $model): void
    {
        $path = FilePath::in(RootFolder::Project, $this->pathOf($model));
        $resolver = $this->fromStub($files, self::STUB, $model);
        $files->write($path, $resolver);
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

        if ($this->isDomainModel($model)) {
            return self::DOMAIN_PREFIX.$area.'\\Resolvers';
        }

        return 'App\\Resolvers\\'.$area;
    }

    private function pathOf(string $model): string
    {
        $namespace = $this->namespaceOf($model);
        $file = class_basename($model).'Resolver.php';

        if ($this->isDomainModel($model)) {
            $area = Str::before(Str::after($namespace, self::DOMAIN_PREFIX), '\\');

            return "domain/{$area}/src/Resolvers/{$file}";
        }

        $folder = str_replace('\\', '/', Str::after($namespace, 'App\\'));

        return "app/{$folder}/{$file}";
    }

    private function isDomainModel(string $model): bool
    {
        return str_starts_with($model, self::DOMAIN_PREFIX);
    }
}
