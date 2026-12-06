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
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

/**
 * Writes a model's subject resolver: the generated Generated/<Model>ResolverMakers trait with every standard maker,
 * rewritten on each run, and the <Model>Resolver that uses it, written once and then left to its own makers; the
 * method lines at its top, one for each of its scope makers, are written anew on each run.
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
            $resolver = $this->withMakers($files->read($path), $model);
            $files->write($path, $this->withMakerDocs($resolver, $model));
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

    /**
     * The resolver with one static method line at the top of its class for each scopeX maker it declares, so an editor
     * knows every maker x and its parameters, called on the class or on an injected resolver alike; the lines written
     * before are replaced.
     *
     * @param  class-string  $model
     */
    private function withMakerDocs(string $resolver, string $model): string
    {
        $class = class_basename($model).'Resolver';
        $docStart = (int) strrpos(Str::before($resolver, "class {$class} "), '/**');
        $docEnd = (int) strpos($resolver, " */\n", $docStart);
        $kept = (string) preg_replace('/^ \* @method (?:static )?ScopedRecords<[^\n]*\n/m', '', substr($resolver, 0, $docEnd));
        $lines = array_map(fn (array $maker) => self::makerDocOf($model, $maker), $this->scopeMakersIn($resolver));

        return $kept.implode('', $lines).substr($resolver, $docEnd);
    }

    /**
     * Each scope maker the resolver declares: its name as called, and its parameters as written.
     *
     * @return list<array{name: string, parameters: string}>
     */
    private function scopeMakersIn(string $resolver): array
    {
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($resolver) ?? [];
        $methods = new NodeFinder()->findInstanceOf($statements, ClassMethod::class);
        $scopes = array_filter($methods, self::isScopeMaker(...));

        return array_values(array_map(self::makerOf(...), $scopes));
    }

    private static function isScopeMaker(ClassMethod $method): bool
    {
        return $method->isStatic() && str_starts_with($method->name->toString(), 'scope');
    }

    /**
     * @return array{name: string, parameters: string}
     */
    private static function makerOf(ClassMethod $method): array
    {
        $documented = self::documentedTypesOf($method);
        $parameters = array_map(fn (Param $parameter) => self::parameterOf($parameter, $documented), $method->params);
        $name = lcfirst(Str::after($method->name->toString(), 'scope'));

        return ['name' => $name, 'parameters' => implode(', ', $parameters)];
    }

    /**
     * The types the maker's doc comment gives its parameters, by name, such as list<string> for an array.
     *
     * @return array<string, string>
     */
    private static function documentedTypesOf(ClassMethod $method): array
    {
        $comment = (string) $method->getDocComment()?->getText();
        preg_match_all('/@param\s+(.+?)\s+\$(\w+)/', $comment, $found, PREG_SET_ORDER);

        return array_column($found, 1, 2);
    }

    /**
     * The parameter as written, with its documented type in place of its declared one when the doc comment gives one.
     *
     * @param  array<string, string>  $documented
     */
    private static function parameterOf(Param $parameter, array $documented): string
    {
        $written = new Standard()->prettyPrint([$parameter]);
        $name = $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';

        if (! array_key_exists($name, $documented) || $parameter->type === null) {
            return $written;
        }

        $declared = new Standard()->prettyPrint([$parameter->type]);

        return $documented[$name].Str::after($written, $declared);
    }

    /**
     * @param  class-string  $model
     * @param  array{name: string, parameters: string}  $maker
     */
    private static function makerDocOf(string $model, array $maker): string
    {
        $subject = class_basename($model);
        $resolver = $subject.'Resolver';
        $answers = implode(', ', [
            "{$resolver}<{$subject}> & RecordResolver<{$subject}>",
            "{$resolver}<Option<{$subject}>> & OptionResolver<{$subject}>",
            "{$resolver}<Collection<int, {$subject}>> & CollectionResolver<{$subject}>",
            "{$resolver}<LengthAwarePaginator<int, {$subject}>> & PaginatorResolver<{$subject}>",
        ]);

        return " * @method static ScopedRecords<{$subject}, {$answers}> {$maker['name']}({$maker['parameters']})\n";
    }
}
