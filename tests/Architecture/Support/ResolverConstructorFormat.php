<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Reflection\Reflector;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver as ResolverAttribute;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use LogicException;
use PhpOption\Option;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\ParsedFile;

/**
 * How a class that injects model resolvers is laid out. Its constructor lists the short-named resolvers under a Resolvers divider, each
 * with its attributes on one line and its doc type, then the dependencies under a Dependencies divider. Above the
 * class stand its #[Scoped] lists under a Resolver Scopes divider, then its doc comment under a Class divider.
 */
final class ResolverConstructorFormat
{
    private const string RESOLVERS = '// ----------[ Resolvers ]----------';

    private const string SCOPES = '// ----------[ Resolver Scopes ]----------';

    private const string CLASS_DIVIDER = '// ----------[ Class ]----------';

    private const string DEPENDENCIES = '// ----------[ Dependencies ]----------';

    private const string AS_ONE = 'ResolvesAs(ModelResolver::ONE)';

    /**
     * For each delegate, the classes its result type names beside the model.
     */
    private const array RESULT_CLASSES = [
        ModelResolver::OPTION => [Option::class],
        ModelResolver::COLLECTION => [Collection::class],
        ModelResolver::PAGINATOR => [LengthAwarePaginator::class],
    ];

    private const int WIDTH = 120;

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
        $resolved = self::withThrownOptionsAsOne($file);

        if ($resolved !== $file->code) {
            return self::formatted(ParsedFile::fromCode($file->path, $resolved));
        }

        $constructor = self::constructorIn($file);

        if ($constructor === null || self::resolversOf($constructor) === []) {
            return $file->code;
        }

        $code = self::withParameters($file->code, $constructor);
        $code = ParameterTypeWriter::write($code, $constructor, self::documentedTypesOf($constructor));

        $code = self::withClassAttributes($code, $file);

        foreach (self::shortNamesOf($constructor) as $name => $short) {
            $code = self::renamed($code, $name, $short);
        }

        $code = self::withImports($code, self::documentedClassesOf($constructor));

        return $code;
    }

    /**
     * The code with the class's attributes laid out above its class: each #[Scoped] under a Resolver Scopes divider,
     * one scope to a line and a blank line between them, then its doc comment and other attributes under a Class
     * divider, which is left out when the class has neither.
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
        $lines = [self::SCOPES, ''];

        foreach ($scoped as $attribute) {
            $lines = [...$lines, ...self::scopedLines($file->code, $attribute), ''];
        }

        if ($comment !== '' || $others !== []) {
            array_push($lines, self::CLASS_DIVIDER, '');
        }

        if ($comment !== '') {
            $lines[] = $comment;
        }

        if ($comment !== '' && $others !== []) {
            $lines[] = '';
        }

        foreach ($others as $attribute) {
            $lines[] = '#['.self::attributeText($file->code, $attribute).']';
        }

        $start = self::attributesStartOf($class);

        return substr($code, 0, $start).implode("\n", $lines)."\n".$declaration;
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
        $dividers = [self::SCOPES."\n\n", self::CLASS_DIVIDER."\n\n"];
        $plain = str_replace($dividers, '', $code);

        return $plain === $code ? $code : (string) preg_replace('/^( \*\/\n)\n(#\[)/m', '$1$2', $plain, 1);
    }

    private static function classIn(ParsedFile $file): Class_|null
    {
        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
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
     * A #[Scoped] of a model with each scope of its list on a line of its own.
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
        $lines = ["#[Scoped({$model}, ["];

        foreach ($list->items as $item) {
            $lines[] = '    '.self::textOf($code, $item->getStartFilePos(), $item->getEndFilePos()).',';
        }

        return [...$lines, '])]'];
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

            $attribute = self::resolvesAsOf($parameter);
            $unwrapped = (string) preg_replace($thrown, '$1', $code);
            $code = substr($unwrapped, 0, $attribute->getStartFilePos()).self::AS_ONE.substr($unwrapped, $attribute->getEndFilePos() + 1);
        }

        return $code;
    }

    private static function resolvesAsOf(Param $parameter): Attribute
    {
        foreach (self::attributesOf($parameter) as $attribute) {
            if ($attribute->name->toString() === ResolvesAs::class) {
                return $attribute;
            }
        }

        throw new LogicException('The parameter has no #[ResolvesAs].');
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
        foreach (new NodeFinder()->findInstanceOf($file->statements, Class_::class) as $class) {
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
     * The delegate class the parameter's #[ResolvesAs] names, or nothing.
     */
    private static function delegateOf(Param $parameter): string
    {
        $names = [];

        foreach (self::attributesOf($parameter) as $attribute) {
            if ($attribute->name->toString() === ResolvesAs::class) {
                return ResolverShapeScan::delegateOf($attribute);
            }

            $names[] = $attribute->name->toString();
        }

        return self::isOneRecordByDefault($names) ? ModelResolver::ONE : '';
    }

    /**
     * Whether a parameter with these attributes and no #[ResolvesAs] resolves as one record: every one but a target
     * for makers, marked #[Resolver] or only #[Locked].
     *
     * @param  list<string>  $names
     */
    private static function isOneRecordByDefault(array $names): bool
    {
        $isLockedOnly = in_array(Locked::class, $names, true) && ! in_array(Bind::class, $names, true);

        return ! $isLockedOnly && ! in_array(ResolverAttribute::class, $names, true);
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
     * The code with the constructor's parameters laid out: resolvers, then the other dependencies.
     */
    private static function withParameters(string $code, ClassMethod $constructor): string
    {
        $resolvers = self::resolversOf($constructor);
        $dependencies = array_values(array_filter($constructor->params, fn (Param $parameter) => ! self::isResolver($parameter)));
        $lines = ['', '        '.self::RESOLVERS, ''];

        foreach ($resolvers as $parameter) {
            $lines = [...$lines, ...self::resolverLines($code, $parameter), ''];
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
     * A resolver's attributes on one line, #[ResolvesAs] first, then #[Bind] and #[Locked], above its declaration; a line
     * past the width keeps those and gives every other attribute a line of its own.
     *
     * @return list<string>
     */
    private static function resolverLines(string $code, Param $parameter): array
    {
        $every = self::attributesOf($parameter);
        $names = array_map(static fn (Attribute $attribute) => $attribute->name->toString(), $every);
        $attributes = array_values(array_filter($every, fn (Attribute $attribute) => self::isWritten($attribute, $names)));
        usort($attributes, fn (Attribute $left, Attribute $right) => self::rankOf($left) <=> self::rankOf($right));
        $texts = array_map(fn (Attribute $attribute) => self::attributeText($code, $attribute), $attributes);

        $joined = '        #['.implode(', ', $texts).']';
        $declaration = '        '.self::declarationOf($code, $parameter).',';

        if ($attributes === []) {
            return [$declaration];
        }

        if (strlen($joined) <= self::WIDTH) {
            return [$joined, $declaration];
        }

        $short = array_filter($attributes, fn (Attribute $attribute) => self::rankOf($attribute) < 3);
        $long = array_filter($attributes, fn (Attribute $attribute) => self::rankOf($attribute) === 3);
        $lines = ['        #['.implode(', ', array_map(fn (Attribute $attribute) => self::attributeText($code, $attribute), $short)).']'];

        foreach ($long as $attribute) {
            $lines[] = '        #['.self::attributeText($code, $attribute).']';
        }

        return [...$lines, $declaration];
    }

    /**
     * Whether the attribute is written out: every one but a #[ResolvesAs] of one record beside a #[Bind] or with no
     * #[Locked], where one record is what the parameter resolves as anyway.
     *
     * @param  list<string>  $names  the parameter's attributes
     */
    private static function isWritten(Attribute $attribute, array $names): bool
    {
        if ($attribute->name->toString() !== ResolvesAs::class || ResolverShapeScan::delegateOf($attribute) !== ModelResolver::ONE) {
            return true;
        }

        return in_array(Locked::class, $names, true) && ! in_array(Bind::class, $names, true);
    }

    private static function attributeText(string $code, Attribute $attribute): string
    {
        return self::textOf($code, $attribute->getStartFilePos(), $attribute->getEndFilePos());
    }

    private static function rankOf(Attribute $attribute): int
    {
        return match ($attribute->name->toString()) {
            ResolvesAs::class => 0,
            Bind::class => 1,
            Locked::class => 2,
            default => 3,
        };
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
        $property = (string) preg_replace("/(EntryValue\\(')".$quoted.'\./', '$1'.$to.'.', $read);

        return (string) preg_replace('/(Resolver|\*  ?[^\n]*?) \$'.$quoted.'\b/', '$1 $'.$to, $property);
    }
}
