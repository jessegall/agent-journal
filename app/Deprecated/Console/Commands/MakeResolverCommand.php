<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\ProjectCode;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Resolver\ModelResolver;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Writes a model's resolver and the trait of its typed reads by id from their stubs, once, and then leaves the
 * resolver to its own scopes and narrowings.
 *
 * @deprecated
 */
final class MakeResolverCommand extends Command
{
    private const string STUB = 'stubs/resolver.stub';

    private const string IDE_SUPPORT_STUB = 'stubs/resolver-ide-support.stub';

    private const string DOMAIN_PREFIX = 'Domain\\';

    protected $signature = 'make:resolver {model : The model class, such as App\Deprecated\Access\Models\User}';

    protected $description = 'Write the target resolver of a model';

    public function handle(FileService $files): int
    {
        $model = ltrim((string) $this->argument('model'), '\\');
        $refusal = $this->refusalOf($files, $model);

        if ($refusal->isDefined()) {
            $this->error($refusal->get());

            return self::FAILURE;
        }

        $this->writeResolver($files, $model);

        return self::SUCCESS;
    }

    /**
     * Why no resolver is written for the class: it is no model, no root model, or its model has a resolver already.
     *
     * @return Option<string>
     */
    private function refusalOf(FileService $files, string $model): Option
    {
        if (! Reflector::extendsType($model, Model::class)) {
            return Some::create("{$model} is no model class.");
        }

        if (! Reflector::extendsType($model, RootModel::class)) {
            return Some::create("{$model} is no root model: a child is read through its root's relationships.");
        }

        return $this->resolverOf($files, $model)
            ->map(static fn (string $existing) => "{$model} already has its resolver {$existing}.");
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
     * @param  class-string<ModelResolver<mixed, Model>>  $resolver
     * @param  class-string  $model
     */
    private static function reads(string $resolver, string $model): bool
    {
        return ! Reflector::of($resolver)->isAbstract() && $resolver::modelClass() === $model;
    }

    /**
     * Writes the model's resolver and its IDE support trait from their stubs.
     */
    private function writeResolver(FileService $files, string $model): void
    {
        $resolverPath = $this->pathOf($model);
        $traitPath = $this->ideSupportPathOf($model);

        $this->writeFromStub($files, self::STUB, $resolverPath, $model);
        $this->writeFromStub($files, self::IDE_SUPPORT_STUB, $traitPath, $model);
    }

    /**
     * Writes the stub, with the model's names in it, to the project file.
     */
    private function writeFromStub(FileService $files, string $stub, string $path, string $model): void
    {
        $code = $this->fromStub($files, $stub, $model);
        $files->write(FilePath::in(RootFolder::Project, $path), $code);
        $this->info("Wrote {$path}.");
    }

    /**
     * A stub with the model's names in it.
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

    /**
     * Where the trait of the resolver's typed reads lives: the Concerns folder beside the resolver.
     */
    private function ideSupportPathOf(string $model): string
    {
        $folder = dirname($this->pathOf($model));
        $file = class_basename($model).'ResolverIdeSupport.php';

        return "{$folder}/Concerns/{$file}";
    }

    private function isDomainModel(string $model): bool
    {
        return str_starts_with($model, self::DOMAIN_PREFIX);
    }
}
