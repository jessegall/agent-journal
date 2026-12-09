<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Domains\Attributes\DependsOn;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds, in one domain's code, a class that names a domain its domain only optionally requires without being marked
 * #[DependsOn] that domain, and a #[DependsOn] that names a domain its domain does not optionally require.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class OptionalDomainUseScan extends ArchitectureValidator
{
    /**
     * @param  array<string, string>  $optionalNamespaces  each optionally required domain's namespace, by its Domain class name
     */
    public function __construct(private array $optionalNamespaces) {}

    public function key(): string
    {
        $declared = json_encode($this->optionalNamespaces, JSON_THROW_ON_ERROR);

        return 'optional-domain-use-2-'.md5($declared);
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $marked = self::dependsOnDomains($class);

            foreach ($marked as $domain) {
                if (! array_key_exists($domain, $this->optionalNamespaces)) {
                    $findings[] = "{$file->path}:{$class->getStartLine()} depends on {$domain}, which is not optional here";
                }
            }

            foreach (NodeIndex::findInstanceOf($class, Name::class) as $name) {
                $domain = $this->optionalDomainOf($name->toString());

                $constant = $name->getAttribute('parent');

                if ($domain === $name->toString()
                    && $constant instanceof ClassConstFetch
                    && $constant->name instanceof Identifier
                    && $constant->name->toLowerString() === 'class'
                    && NameScan::declaresOptionalRequirement($constant)) {
                    continue;
                }

                if ($domain !== '' && ! in_array($domain, $marked, true)) {
                    $findings[] = "{$file->path}:{$name->getStartLine()} names optional domain {$domain} unmarked";
                }
            }
        }

        return array_values(array_unique($findings));
    }

    /**
     * The domain classes the class's #[DependsOn] attributes name.
     *
     * @return list<string>
     */
    private static function dependsOnDomains(ClassLike $class): array
    {
        $domains = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->toString() !== DependsOn::class || $attribute->args === []) {
                    continue;
                }

                $value = $attribute->args[0]->value;

                if ($value instanceof ClassConstFetch && $value->class instanceof Name) {
                    $domains[] = $value->class->toString();
                }
            }
        }

        return $domains;
    }

    /**
     * The optionally required domain whose namespace holds the name, or an empty string for none.
     */
    private function optionalDomainOf(string $name): string
    {
        foreach ($this->optionalNamespaces as $domain => $namespace) {
            if (str_starts_with($name, $namespace.'\\') || $name === $domain) {
                return $domain;
            }
        }

        return '';
    }
}
