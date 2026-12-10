<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Models\Support\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Paged;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\EntryPath;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use LogicException;
use PhpOption\Option;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * How a class that injects model resolvers is laid out: resolvers, then dependencies, under their dividers in the
 * constructor; #[Scoped] lists under a Scopes divider above the class. The rules are in reading-records.md.
 */
final class ResolverConstructorFormat
{
    private const string RESOLVERS = '// ----------[ Resolvers ]----------';

    private const string SCOPES = '// ----------[ Scopes ]----------';

    private const string ATTRIBUTES = '// ----------[ Attributes ]----------';

    private const string DEPENDENCIES = '// ----------[ Dependencies ]----------';

    /**
     * For each delegate, the classes its result type names beside the model.
     */
    private const array RESULT_CLASSES = [
        ModelResolver::OPTION => [Option::class],
        ModelResolver::COLLECTION => [Collection::class],
        ModelResolver::PAGINATOR => [LengthAwarePaginator::class],
        Resolve::KEY_QUERY => [JournalBuilder::class, Model::class],
    ];

    /**
     * The constant of Resolve that names each delegate.
     */
    private const array RESOLVE_NAMES = [
        Resolve::ONE => 'ONE',
        Resolve::OPTIONAL => 'OPTIONAL',
        Resolve::COLLECTION => 'COLLECTION',
        Resolve::PAGINATOR => 'PAGINATOR',
        Resolve::KEY_QUERY => 'KEY_QUERY',
    ];

    private const int WIDTH = 120;

    /**
     * The doc tags PHPStan reads only from a doc comment above a class's attributes.
     */
    private const string GENERIC_TAGS = '/@(?:extends|implements|template|use)\b/';

    /**
     * The divider and doc comments that stand between a class's last attribute and its declaration.
     */
    private const string COMMENTS_BEFORE_CLASS = '/^(?:\s*(?:\/\/[^\n]*|\/\*\*.*?\*\/))*/s';

    private const array PLURAL_DELEGATES = [ModelResolver::COLLECTION, ModelResolver::PAGINATOR];

    /**
     * The file's code with its class's constructor written this way; a file whose class injects no model
     * resolver is returned as it is.
     */
    public static function formatted(ParsedFile $file): string
    {
        $bound = BoundIdScopeLayout::moved($file);

        if ($bound !== $file->code) {
            return self::formatted(ParsedFile::fromCode($file->path, $bound));
        }

        $resolved = self::withThrownOptionsAsOne($file);

        if ($resolved !== $file->code) {
            return self::formatted(ParsedFile::fromCode($file->path, $resolved));
        }

        $constructor = self::constructorIn($file);

        if ($constructor === null) {
            return $file->code;
        }

        if (self::resolversOf($constructor) === []) {
            return self::withoutParameterDividers($file->code, $constructor);
        }

        $code = self::withParameters($file->code, $constructor);
        $code = ParameterTypeWriter::write($code, $constructor, self::documentedTypesOf($constructor));

        $code = self::withClassAttributes($code, $file);

        foreach (self::shortNamesOf($constructor) as $name => $short) {
            $code = self::renamed($code, $name, $short);
        }

        $code = self::withImports($code, [...self::documentedClassesOf($constructor), ...self::attributeClassesIn($code)]);

        return $code;
    }

    /**
     * The class's attributes laid out above it under their dividers, its doc comment straight above the class, or
     * first of all when it holds generic tags, where PHPStan reads it.
     */
    private static function withClassAttributes(string $code, ParsedFile $file): string
    {
        $class = self::classIn($file);
        $attributes = $class === null ? [] : self::attributesOf($class);
        $scoped = array_values(array_filter($attributes, self::isScoped(...)));

        if ($class === null) {
            return $code;
        }

        if ($scoped === []) {
            return self::withoutClassDividers($code);
        }

        $others = array_values(array_filter($attributes, fn (Attribute $attribute) => ! self::isScoped($attribute)));
        $last = $class->attrGroups[count($class->attrGroups) - 1];
        $rest = substr($code, $last->getEndFilePos() + 1);
        $declaration = ltrim((string) preg_replace(self::COMMENTS_BEFORE_CLASS, '', $rest));
        $comment = self::documentOf($class, $rest);
        $isGeneric = preg_match(self::GENERIC_TAGS, $comment) === 1;
        $lines = $isGeneric ? [$comment, self::SCOPES, ''] : [self::SCOPES, ''];

        foreach ($scoped as $attribute) {
            $lines = [...$lines, ...self::scopedLines($file->code, $attribute), ''];
        }

        $lines = [
            ...$lines,
            ...self::dividedLines(self::ATTRIBUTES, $file->code, $others),
        ];

        if ($comment !== '' && ! $isGeneric) {
            $lines[] = $comment;
        }

        if ($isGeneric) {
            array_pop($lines);
        }

        $start = self::attributesStartOf($class);

        return substr($code, 0, $start).implode("\n", $lines)."\n".$declaration;
    }

    /**
     * The attributes under their divider, each on a line of its own and a blank line after the last; nothing when
     * there is none.
     *
     * @param  list<Attribute>  $attributes
     * @return list<string>
     */
    private static function dividedLines(string $divider, string $code, array $attributes): array
    {
        if ($attributes === []) {
            return [];
        }

        $lines = [$divider, ''];

        foreach ($attributes as $attribute) {
            $lines[] = '#['.self::attributeText($code, $attribute).']';
        }

        return [...$lines, ''];
    }

    /**
     * The class's doc comment, wherever it stands: above its attributes, among them, or below the last, in the code
     * that follows it.
     */
    private static function documentOf(Class_ $class, string $rest): string
    {
        foreach ([$class, ...$class->attrGroups] as $node) {
            if ($node->getDocComment() !== null) {
                return $node->getDocComment()->getText();
            }
        }

        $isBelow = preg_match(self::COMMENTS_BEFORE_CLASS, $rest, $before) === 1;

        return $isBelow && preg_match('/\/\*\*.*?\*\//s', $before[0], $found) === 1 ? $found[0] : '';
    }

    /**
     * The code of a class with no scope list: no divider above its class, and its doc comment straight above its
     * attributes.
     */
    private static function withoutClassDividers(string $code): string
    {
        $dividers = [self::SCOPES."\n\n", self::ATTRIBUTES."\n\n"];
        $plain = str_replace($dividers, '', $code);

        return $plain === $code ? $code : (string) preg_replace('/^( \*\/\n)\n(#\[)/m', '$1$2', $plain, 1);
    }

    private static function classIn(ParsedFile $file): Class_|null
    {
        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->getMethod('__construct') !== null) {
                return $class;
            }
        }

        return null;
    }

    private static function isScoped(Attribute $attribute): bool
    {
        return $attribute->name->toString() === Scoped::class;
    }

    /**
     * Where the class's head starts: at its doc comment, a divider comment or its first attribute, whichever is first.
     */
    private static function attributesStartOf(Class_ $class): int
    {
        $start = $class->attrGroups[0]->getStartFilePos();

        foreach ($class->getComments() as $comment) {
            $start = min($start, $comment->getStartFilePos());
        }

        return $start;
    }

    /**
     * A #[Scoped] of a model on one line when its list fits the width, else with each scope on a line of its own.
     *
     * @return list<string>
     */
    private static function scopedLines(string $code, Attribute $attribute): array
    {
        $list = $attribute->args[1]->value ?? null;

        if (! $list instanceof Array_) {
            return ['#['.self::attributeText($code, $attribute).']'];
        }

        $model = self::textOf($code, $attribute->args[0]->getStartFilePos(), $attribute->args[0]->getEndFilePos());
        $scopes = array_map(fn (ArrayItem $item) => self::textOf($code, $item->getStartFilePos(), $item->getEndFilePos()), $list->items);
        $joined = "#[Scoped({$model}, [".implode(', ', $scopes).'])]';

        if (strlen($joined) <= self::WIDTH && ! str_contains($joined, "\n")) {
            return [$joined];
        }

        $lines = array_values(array_map(static fn (string $scope) => '    '.$scope.',', $scopes));

        return ["#[Scoped({$model}, [", ...$lines, '])]'];
    }

    /**
     * The code with each resolver that resolves as an option and is only read with resolve()->getOrThrow(...)
     * resolving as one record, which refuses a missing record itself.
     */
    private static function withThrownOptionsAsOne(ParsedFile $file): string
    {
        $constructor = self::constructorIn($file);
        $code = $file->code;

        $resolvers = $constructor === null ? [] : self::resolversOf($constructor);

        foreach (array_reverse($resolvers) as $parameter) {
            $read = '\$this->'.preg_quote(self::nameOf($parameter), '/').'\b';
            $thrown = '/('.$read.'(?:->\w+\(\))*->resolve\(\))->getOrThrow\((?:[^()]|\([^()]*\))*\)/';
            $reads = (int) preg_match_all('/'.$read.'/', $code);
            $isOnlyThrown = $reads > 0 && $reads === (int) preg_match_all($thrown, $code);

            if (self::delegateOf($parameter) !== ModelResolver::OPTION || ! $isOnlyThrown) {
                continue;
            }

            $attribute = self::resolveOf($parameter);
            $unwrapped = (string) preg_replace($thrown, '$1', $code);
            $asOne = 'Resolve(Resolve::ONE)';
            $code = substr($unwrapped, 0, $attribute->getStartFilePos()).$asOne.substr($unwrapped, $attribute->getEndFilePos() + 1);
        }

        return $code;
    }

    private static function resolveOf(Param $parameter): Attribute
    {
        foreach (self::attributesOf($parameter) as $attribute) {
            if (self::isResolveForm($attribute)) {
                return $attribute;
            }
        }

        throw new LogicException('The parameter has no #[Resolve].');
    }

    /**
     * The attribute classes the written resolver lines name.
     *
     * @return list<class-string>
     */
    private static function attributeClassesIn(string $code): array
    {
        $classes = [];

        if (preg_match('/[\\[ ]Bind[\\](,]/', $code) === 1) {
            $classes[] = EntryPath::class;
        }

        if (str_contains($code, 'Resolve(Resolve::')) {
            $classes[] = Resolve::class;
        }

        if (preg_match('/[\\[ ]Optional[\\](,]/', $code) === 1) {
            $classes[] = Optional::class;
        }

        if (preg_match('/[\\[ ]Many[\\](,]/', $code) === 1) {
            $classes[] = Many::class;
        }

        if (preg_match('/[\\[ ]Paged[\\](,]/', $code) === 1) {
            $classes[] = Paged::class;
        }

        if (str_contains($code, 'Load(')) {
            $classes[] = Load::class;
        }

        return $classes;
    }

    /**
     * The classes the doc types of the resolver parameters name: each model, and what holds it.
     *
     * @return list<class-string>
     */
    private static function documentedClassesOf(ClassMethod $constructor): array
    {
        $classes = [];

        foreach (self::resolversOf($constructor) as $parameter) {
            $delegate = self::delegateOf($parameter);
            $resolver = self::typeOf($parameter);

            if ($delegate !== '' && Reflector::extendsType($resolver, ModelResolver::class)) {
                array_push($classes, $resolver::modelClass(), ...self::RESULT_CLASSES[$delegate] ?? []);
            }
        }

        return array_values(array_unique($classes));
    }

    /**
     * The code with a use line for each class it does not import yet and that no other import already names.
     *
     * @param  list<class-string>  $classes
     */
    private static function withImports(string $code, array $classes): string
    {
        foreach ($classes as $class) {
            $short = class_basename($class);
            $isNamed = preg_match('/^use [^;]*\\\\'.$short.';|^use [^;]* as '.$short.';|^(?:final |abstract |readonly )*class '.$short.'\b/m', $code) === 1;
            $isInNamespace = str_contains($code, 'namespace '.Str::beforeLast($class, '\\').';');

            if (! $isNamed && ! $isInNamespace) {
                $code = Str::replaceFirst("\nuse ", "\nuse {$class};\nuse ", $code);
            }
        }

        return $code;
    }

    /**
     * The doc type each resolver parameter has, by its name.
     *
     * @return array<string, string>
     */
    private static function documentedTypesOf(ClassMethod $constructor): array
    {
        $types = [];

        foreach (self::resolversOf($constructor) as $parameter) {
            $types[self::nameOf($parameter)] = ResolverShapeRule::documentedTypeOf(self::typeOf($parameter), self::delegateOf($parameter));
        }

        return array_filter($types);
    }

    private static function constructorIn(ParsedFile $file): ClassMethod|null
    {
        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $constructor = $class->getMethod('__construct');

            if ($constructor !== null && self::isWhollyPromoted($constructor)) {
                return $constructor;
            }
        }

        return null;
    }

    private static function isWhollyPromoted(ClassMethod $constructor): bool
    {
        return array_all($constructor->params, fn (Param $parameter) => $parameter->flags !== 0);
    }

    /**
     * The parameters that are model resolvers, in their order.
     *
     * @return list<Param>
     */
    private static function resolversOf(ClassMethod $constructor): array
    {
        return array_values(array_filter($constructor->params, self::isResolver(...)));
    }

    private static function isResolver(Param $parameter): bool
    {
        $type = self::typeOf($parameter);

        return Reflector::exists($type) && Reflector::extendsType($type, ModelResolver::class);
    }

    private static function typeOf(Param $parameter): string
    {
        return $parameter->type instanceof Name ? $parameter->type->toString() : '';
    }

    private static function nameOf(Param $parameter): string
    {
        return $parameter->var instanceof Variable && is_string($parameter->var->name) ? $parameter->var->name : '';
    }

    /**
     * The delegate class the parameter's #[Resolve] names, else one record; nothing for a target
     * whose makers are still called.
     */
    private static function delegateOf(Param $parameter): string
    {
        $names = [];

        $bound = '';

        foreach (self::attributesOf($parameter) as $attribute) {
            $bound = ResolverShapeScan::delegateOfAttribute($attribute) ?: $bound;
            $names[] = $attribute->name->toString();
        }

        if ($bound !== '') {
            return $bound;
        }

        return self::isOneRecordByDefault($names) ? ModelResolver::ONE : '';
    }

    /**
     * Whether a parameter with these attributes and no delegate named resolves as one record: every one but a target
     * for makers, marked #[Resolver].
     *
     * @param  list<string>  $names
     */
    private static function isOneRecordByDefault(array $names): bool
    {
        return ! in_array(ResolverAttribute::class, $names, true);
    }

    /**
     * @return list<Attribute>
     */
    private static function attributesOf(Param|Class_ $holder): array
    {
        $attributes = [];

        foreach ($holder->attrGroups as $group) {
            array_push($attributes, ...$group->attrs);
        }

        return $attributes;
    }

    /**
     * The code with the dividers taken out of a constructor that holds no resolver, its parameters one to a line.
     */
    private static function withoutParameterDividers(string $code, ClassMethod $constructor): string
    {
        if ($constructor->params === []) {
            return $code;
        }

        $first = $constructor->params[0];
        $last = $constructor->params[count($constructor->params) - 1];
        $open = (int) strrpos(substr($code, 0, $first->getStartFilePos()), '(') + 1;
        $close = (int) strpos($code, ')', $last->getEndFilePos());
        $parameters = substr($code, $open, $close - $open);

        if (! str_contains($parameters, self::RESOLVERS) && ! str_contains($parameters, self::DEPENDENCIES)) {
            return $code;
        }

        $lines = [];

        foreach ($constructor->params as $parameter) {
            array_push($lines, ...self::dependencyLines($code, $parameter));
        }

        return substr($code, 0, $open)."\n".implode("\n", $lines)."\n    ".substr($code, $close);
    }

    /**
     * The code with the constructor's parameters laid out: resolvers, then the other dependencies.
     */
    private static function withParameters(string $code, ClassMethod $constructor): string
    {
        $resolvers = self::resolversOf($constructor);
        $shortNames = self::shortNamesOf($constructor);
        $dependencies = array_values(array_filter($constructor->params, fn (Param $parameter) => ! self::isResolver($parameter)));
        $lines = ['', '        '.self::RESOLVERS, ''];

        foreach ($resolvers as $parameter) {
            $lines = [...$lines, ...self::resolverLines($code, $parameter, $shortNames), ''];
        }

        if ($dependencies !== []) {
            array_push($lines, '        '.self::DEPENDENCIES, '');
        }

        foreach ($dependencies as $parameter) {
            array_push($lines, ...self::dependencyLines($code, $parameter));
        }

        if ($dependencies !== []) {
            $lines[] = '';
        }

        $first = $constructor->params[0];
        $last = $constructor->params[count($constructor->params) - 1];
        $open = (int) strrpos(substr($code, 0, $first->getStartFilePos()), '(') + 1;
        $close = (int) strpos($code, ')', $last->getEndFilePos());

        return substr($code, 0, $open)."\n".implode("\n", $lines)."\n    ".substr($code, $close);
    }

    /**
     * A resolver's attributes on one line, #[Resolve], #[EntryPath] and #[Lock], above its declaration; a line
     * past the width keeps those and gives every other attribute a line of its own.
     *
     * @param  array<string, string>  $shortNames  the name each resolver property is written with
     * @return list<string>
     */
    private static function resolverLines(string $code, Param $parameter, array $shortNames): array
    {
        $kept = array_values(array_filter(self::attributesOf($parameter), self::isKeptAsWritten(...)));
        usort($kept, fn (Attribute $left, Attribute $right) => self::rankOf($left) <=> self::rankOf($right));
        $short = array_values(array_filter($kept, fn (Attribute $attribute) => self::rankOf($attribute) < 4));
        $long = array_values(array_filter($kept, fn (Attribute $attribute) => self::rankOf($attribute) === 4));
        $shortTexts = [...self::delegateTexts($code, $parameter, $shortNames), ...self::textsOf($code, $short)];
        $texts = [...$shortTexts, ...self::textsOf($code, $long)];

        $joined = '        #['.implode(', ', $texts).']';
        $declaration = '        '.self::declarationOf($code, $parameter).',';

        if ($texts === []) {
            return [$declaration];
        }

        if (strlen($joined) <= self::WIDTH || $shortTexts === []) {
            return [$joined, $declaration];
        }

        $lines = ['        #['.implode(', ', $shortTexts).']'];

        foreach (self::textsOf($code, $long) as $text) {
            $lines[] = '        #['.$text.']';
        }

        return [...$lines, $declaration];
    }

    /**
     * @param  list<Attribute>  $attributes
     * @return list<string>
     */
    private static function textsOf(string $code, array $attributes): array
    {
        return array_map(fn (Attribute $attribute) => self::attributeText($code, $attribute), $attributes);
    }

    /**
     * Whether the attribute is written as it stands: every one but #[Resolve], its short forms and #[EntryPath], which
     * are written anew.
     */
    private static function isKeptAsWritten(Attribute $attribute): bool
    {
        return ! self::isResolveForm($attribute) && $attribute->name->toString() !== EntryPath::class;
    }

    /**
     * What the parameter resolves as and is bound to, in its shortest form: one record is left out, and a bind
     * to the id under the parameter's own name names nothing.
     *
     * @param  array<string, string>  $shortNames  the name each resolver property is written with
     * @return list<string>
     */
    private static function delegateTexts(string $code, Param $parameter, array $shortNames): array
    {
        $written = array_values(array_filter(self::attributesOf($parameter), fn (Attribute $attribute) => ! self::isKeptAsWritten($attribute)));
        $delegate = self::delegateOf($parameter);
        $bind = self::bindTextsOf($code, $parameter, $shortNames);

        if ($written === [] || $delegate === '' || $bind->isEmpty()) {
            return self::textsOf($code, $written);
        }

        $resolve = match ($delegate) {
            ModelResolver::ONE => [],
            Resolve::OPTIONAL => ['Optional'],
            Resolve::COLLECTION => ['Many'],
            Resolve::PAGINATOR => ['Paged'],
            default => ['Resolve(Resolve::'.self::RESOLVE_NAMES[$delegate].')'],
        };

        return [...$resolve, ...$bind->get()];
    }

    /**
     * The parameter's bind as it is written: nothing without one, EntryPath for the id under the parameter's own name,
     * else EntryPath with its path; none when the bind names no plain string.
     *
     * @param  array<string, string>  $shortNames  the name each resolver property is written with
     * @return Option<list<string>>
     */
    private static function bindTextsOf(string $code, Param $parameter, array $shortNames): Option
    {
        foreach (self::attributesOf($parameter) as $attribute) {
            if ($attribute->name->toString() === EntryPath::class) {
                $name = self::nameOf($parameter);
                $written = $shortNames[$name] ?? $name;
                $isList = self::delegateOf($parameter) === Resolve::COLLECTION;

                return self::textsOfBind($code, $attribute, self::boundIdOf($name, $isList), self::boundIdOf($written, $isList));
            }
        }

        return Option::fromValue([]);
    }

    /**
     * The name a bare bind reads for the property: $session by sessionId, and a list of $inboxes by inboxIds.
     */
    private static function boundIdOf(string $name, bool $isList): string
    {
        return $isList ? Str::singular($name).'Ids' : $name.'Id';
    }

    /**
     * A bare bind reads the id under the property's first name, so a renamed property names that id itself.
     *
     * @return Option<list<string>>
     */
    private static function textsOfBind(string $code, Attribute $bind, string $boundId, string $writtenId): Option
    {
        if (count($bind->args) > 1 || isset($bind->args[0]->name)) {
            return Option::fromValue([self::attributeText($code, $bind)]);
        }

        $first = $bind->args[0]->value ?? null;

        if (! $first instanceof String_ && $first !== null) {
            return Option::fromValue(null);
        }

        $path = $first === null || $first->value === '' ? $boundId : $first->value;

        return Option::fromValue($path === $writtenId ? ['Bind'] : ["Bind('{$path}')"]);
    }

    private static function attributeText(string $code, Attribute $attribute): string
    {
        $text = self::textOf($code, $attribute->getStartFilePos(), $attribute->getEndFilePos());

        return str_replace('\\'.Load::class.'(', 'Load(', $text);
    }

    private static function rankOf(Attribute $attribute): int
    {
        if (self::isResolveForm($attribute)) {
            return 0;
        }

        return match ($attribute->name->toString()) {
            EntryPath::class => 1,
            Lock::class => 2,
            Load::class => 3,
            default => 4,
        };
    }

    /**
     * Whether the attribute is #[Resolve] or one of its short forms, such as #[Optional] or #[Many].
     */
    private static function isResolveForm(Attribute $attribute): bool
    {
        return ResolverShapeScan::delegateOfAttribute($attribute) !== '';
    }

    /**
     * A dependency as it is written, each of its attribute groups on a line of its own.
     *
     * @return list<string>
     */
    private static function dependencyLines(string $code, Param $parameter): array
    {
        $lines = [];

        foreach ($parameter->attrGroups as $group) {
            $lines[] = '        '.self::textOf($code, $group->getStartFilePos(), $group->getEndFilePos());
        }

        $lines[] = '        '.self::declarationOf($code, $parameter).',';

        return $lines;
    }

    /**
     * The parameter as written after its attributes: its modifiers, type, name and default.
     */
    private static function declarationOf(string $code, Param $parameter): string
    {
        $start = $parameter->getStartFilePos();

        foreach ($parameter->attrGroups as $group) {
            $start = $group->getEndFilePos() + 1;
        }

        return trim(self::textOf($code, $start, $parameter->getEndFilePos()));
    }

    private static function textOf(string $code, int $start, int $end): string
    {
        return substr($code, $start, $end - $start + 1);
    }

    /**
     * The name each resolver parameter gets, by the name it has: the last word of its resolver before Resolver, the
     * plural for a collection or a page, the word before it when that name is taken, and its own name when two
     * parameters share one resolver or no word is free.
     *
     * @return array<string, string>
     */
    private static function shortNamesOf(ClassMethod $constructor): array
    {
        $resolvers = self::resolversOf($constructor);
        $counts = array_count_values(array_map(self::typeOf(...), $resolvers));
        $taken = array_map(self::nameOf(...), array_filter($constructor->params, fn (Param $parameter) => ! self::isResolver($parameter)));
        $names = [];

        foreach ($resolvers as $parameter) {
            $current = self::nameOf($parameter);
            $candidates = $counts[self::typeOf($parameter)] === 1 ? self::wordsOf($parameter) : [];
            $free = array_values(array_filter([...$candidates, $current], fn (string $word) => $word === $current || ! in_array($word, $taken, true)));
            $names[$current] = $free[0];
            $taken[] = $free[0];
        }

        return $names;
    }

    /**
     * The words of the resolver's name before Resolver, last first, each as a property name.
     *
     * @return list<string>
     */
    private static function wordsOf(Param $parameter): array
    {
        $subject = Str::beforeLast(class_basename(self::typeOf($parameter)), 'Resolver');
        $words = array_reverse(Str::ucsplit($subject));
        $isPlural = in_array(self::delegateOf($parameter), self::PLURAL_DELEGATES, true);

        return array_values(array_map(fn (string $word) => lcfirst($isPlural ? Str::plural($word) : $word), $words));
    }

    /**
     * The code with a property of the class renamed everywhere it is written.
     */
    private static function renamed(string $code, string $from, string $to): string
    {
        if ($from === $to) {
            return $code;
        }

        $quoted = preg_quote($from, '/');
        $read = (string) preg_replace('/\$this->'.$quoted.'\b/', '$this->'.$to, $code);

        return (string) preg_replace('/(Resolver|\*  ?[^\n]*?) \$'.$quoted.'\b/', '$1 $'.$to, $read);
    }
}
