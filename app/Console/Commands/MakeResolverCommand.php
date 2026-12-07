<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\RootFolder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PhpOption\Option;
use PhpParser\Comment;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;

/**
 * Writes a model's target resolver, once, and then leaves it to its own makers; the method lines at its top, one for
 * each maker by id and each of its scope makers, are written anew on each run.
 */
final class MakeResolverCommand extends Command
{
    private const string STUB = 'stubs/resolver.stub';

    private const string DOMAIN_PREFIX = 'Domain\\';

    /**
     * The classes a scope maker's method line names.
     */
    private const array METHOD_LINE_IMPORTS = [
        ScopedRecordSelection::class,
        RecordPage::class,
        Option::class,
        Collection::class,
        LengthAwarePaginator::class,
    ];

    protected $signature = 'make:resolver {model : The model class, such as App\Access\Models\User}';

    protected $description = 'Write the target resolver of a model';

    public function handle(FileService $files): int
    {
        $model = ltrim((string) $this->argument('model'), '\\');

        if (! Reflector::extendsType($model, Model::class)) {
            $this->error("{$model} is no model class.");

            return self::FAILURE;
        }

        $this->writeResolver($files, $model);

        return self::SUCCESS;
    }

    /**
     * Writes the model's resolver from its stub, or keeps the one there.
     *
     * @param  class-string  $model
     */
    private function writeResolver(FileService $files, string $model): void
    {
        $path = FilePath::in(RootFolder::Project, $this->pathOf($model));

        if ($files->exists($path)) {
            $files->write($path, $this->withMethodLines($files->read($path), $model));
            $this->info("Kept {$this->pathOf($model)}.");

            return;
        }

        $resolver = $this->fromStub($files, self::STUB, $model);
        $files->write($path, $this->withMethodLines($resolver, $model));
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

    /**
     * The resolver with one static method line at the top of its class for each scopeX maker it declares, so an editor
     * knows every maker x and its parameters, called on the class or on an injected resolver alike; the lines written
     * before are replaced.
     *
     * @param  class-string  $model
     */
    private function withMethodLines(string $resolver, string $model): string
    {
        $class = class_basename($model).'Resolver';
        $commentStart = (int) strrpos(Str::before($resolver, "class {$class} "), '/**');
        $commentEnd = (int) strpos($resolver, " */\n", $commentStart);
        $withoutMethods = (string) preg_replace('/^ \* @(phpstan-)?method [^\n]*\n/m', '', substr($resolver, 0, $commentEnd));
        $kept = (string) preg_replace('/( \*\n)+$/', '', $withoutMethods);

        $makers = [
            ...self::idMethodsOf($model),
            ...$this->scopeMethodsIn($resolver),
        ];

        $methodLines = implode('', array_map(self::methodLineOf(...), $makers));
        $typedLines = implode('', array_map(self::typedMethodLineOf(...), $makers));
        $typedGroup = $typedLines === '' ? '' : " *\n{$typedLines}";
        $documented = $kept.$methodLines.$typedGroup.substr($resolver, $commentEnd);

        return self::withImports($documented, self::METHOD_LINE_IMPORTS);
    }

    /**
     * The resolver with a use line for each class its method lines name that it does not import yet.
     *
     * @param  list<class-string>  $classes
     */
    private static function withImports(string $resolver, array $classes): string
    {
        $missing = collect($classes)
            ->filter(fn (string $class) => self::isNamedInMethodLines($resolver, $class))
            ->reject(fn (string $class) => str_contains($resolver, "\nuse {$class};\n"))
            ->all();
        $lines = array_map(fn (string $class) => "use {$class};\n", $missing);

        return Str::replaceFirst("\nuse ", "\n".implode('', $lines).'use ', $resolver);
    }

    /**
     * Whether one of the resolver's method lines names the class by its short name.
     */
    private static function isNamedInMethodLines(string $resolver, string $class): bool
    {
        $shortName = class_basename($class);

        return preg_match("/^ \\* @(phpstan-)?method [^\\n]*\\b{$shortName}\\b/m", $resolver) === 1;
    }

    /**
     * Each scope maker the resolver declares: its name as called, and its parameters as written.
     *
     * @return list<array{name: string, parameters: string, returnType: string}>
     */
    private function scopeMethodsIn(string $resolver): array
    {
        $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($resolver);
        $methods = new NodeFinder()->findInstanceOf((array) $statements, ClassMethod::class);
        $scopes = array_filter($methods, self::isScopeMethod(...));

        return array_values(array_map(self::calledMethodOf(...), $scopes));
    }

    private static function isScopeMethod(ClassMethod $method): bool
    {
        return $method->isStatic() && str_starts_with($method->name->toString(), 'scope');
    }

    /**
     * The base's makers of one record, an option, a collection and a page by id, with what each answers.
     *
     * @param  class-string  $model
     * @return list<array{name: string, parameters: string, returnType: string}>
     */
    private static function idMethodsOf(string $model): array
    {
        $target = class_basename($model);
        $resolver = $target.'Resolver';

        return [
            [
                'name' => 'one',
                'parameters' => 'string $id',
                'returnType' => "{$resolver}<{$target}>",
            ],
            [
                'name' => 'option',
                'parameters' => 'string $id',
                'returnType' => "{$resolver}<Option<{$target}>>",
            ],
            [
                'name' => 'collection',
                'parameters' => 'string ...$ids',
                'returnType' => "{$resolver}<Collection<int, {$target}>>",
            ],
            [
                'name' => 'paginator',
                'parameters' => 'RecordPage $page, string ...$ids',
                'returnType' => "{$resolver}<LengthAwarePaginator<int, {$target}>>",
            ],
        ];
    }

    /**
     * A maker as its method line names it: its name as called, its parameters as written, and what it answers: the
     * type its doc comment returns, or none for a maker of scoped records.
     *
     * @return array{name: string, parameters: string, returnType: string}
     */
    private static function calledMethodOf(ClassMethod $method): array
    {
        $documented = self::documentedTypesOf($method);
        $parameters = array_map(fn (Param $parameter) => self::parameterOf($parameter, $documented), $method->params);
        $name = lcfirst(Str::after($method->name->toString(), 'scope'));
        $comment = self::commentOf($method);
        $returnType = preg_match('/@return\s+(.+?)\s*$/m', $comment, $found) === 1 ? $found[1] : '';
        $scoped = str_starts_with($returnType, 'ScopedRecordSelection<') ? '' : $returnType;

        return [
            'name' => $name,
            'parameters' => implode(', ', $parameters),
            'returnType' => $scoped,
        ];
    }

    /**
     * The types the maker's doc comment gives its parameters, by name, such as list<string> for an array.
     *
     * @return array<string, string>
     */
    private static function documentedTypesOf(ClassMethod $method): array
    {
        $comment = self::commentOf($method);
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
     * A maker as an instance method that names what it resolves, such as ChatResolver<Option<Chat>>. PhpStorm cannot
     * read a type with a comma in a method line, so such a type is written plain here and whole in a typed line.
     *
     * @param  array{name: string, parameters: string, returnType: string}  $called
     */
    private static function methodLineOf(array $called): string
    {
        $type = self::answerTypeOf($called);
        $readableType = str_contains($type, ',') ? self::withoutTypeArguments($type) : $type;

        return " * @method {$readableType} ".self::signatureOf($called)."\n";
    }

    /**
     * The maker for the type check alone, when its type has a comma an editor cannot read; empty otherwise.
     *
     * @param  array{name: string, parameters: string, returnType: string}  $called
     */
    private static function typedMethodLineOf(array $called): string
    {
        $type = self::answerTypeOf($called);

        if (! str_contains($type, ',')) {
            return '';
        }

        return " * @phpstan-method {$type} ".self::signatureOf($called)."\n";
    }

    /**
     * What the maker answers, the first type of an intersection.
     *
     * @param  array{name: string, parameters: string, returnType: string}  $called
     */
    private static function answerTypeOf(array $called): string
    {
        $returnType = $called['returnType'] === '' ? 'ScopedRecordSelection' : $called['returnType'];

        return trim(Str::before($returnType, '&'));
    }

    /**
     * The maker's name and its parameters, written plain.
     *
     * @param  array{name: string, parameters: string, returnType: string}  $called
     */
    private static function signatureOf(array $called): string
    {
        $plainParameters = self::withoutTypeArguments($called['parameters']);

        return "{$called['name']}({$plainParameters})";
    }

    /**
     * A type without what stands between its angle brackets: an editor does not read a nested one in a method line.
     */
    private static function withoutTypeArguments(string $type): string
    {
        $shorter = (string) preg_replace('/<[^<>]*>/', '', $type);

        if ($shorter === $type) {
            return $type;
        }

        return self::withoutTypeArguments($shorter);
    }

    /**
     * The text of the comments written above the method, its doc comment among them.
     */
    private static function commentOf(ClassMethod $method): string
    {
        $texts = array_map(fn (Comment $comment) => $comment->getText(), $method->getComments());

        return implode("\n", $texts);
    }
}
