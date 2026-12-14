<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain that builds another domain's command or event: a domain dispatches only its own commands and raises only its
 * own events, and reaches another domain through its API. Only a state may yield a command of another domain. Each fault
 * is "line<TAB>Domain builds Other's Class".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForeignMessageValidator extends CodeValidator
{
    /**
     * The domain a class belongs to, as its first group: Domain\<Name> or Domain\Core\<Name>, also inside a fixture's
     * namespace.
     */
    private const string DOMAIN_NAMESPACE = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)(?:\\\\|$)/';

    /**
     * The class every state extends.
     */
    private const string STATE_CLASS = 'ActorState';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-message:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#/domain/(?:Core/)?\w+/tests/#', $file->path) === 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $domain = self::domainOf($class->namespacedName?->toString() ?? '');

            if ($domain === '') {
                continue;
            }

            foreach (self::creationsIn($class) as $creation) {
                $built = $creation->class instanceof Name ? DomainDependencyReader::fullNameOf($creation->class) : '';
                $builtDomain = self::domainOf($built);

                $isForeign = $builtDomain !== '' && $builtDomain !== $domain;

                if ($isForeign && self::isMessage($built) && ! self::isYieldedByState($class, $built)) {
                    $faults[] = "{$creation->getStartLine()}\t{$domain} builds {$builtDomain}'s ".class_basename($built);
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A domain builds only its own commands and events: call the method of the other domain\'s API that does the '
            .'work, or let that domain listen to your event. Only a state may yield another domain\'s command.';
    }

    /**
     * Where the class makes an object: each new, and each call of a static method of a class.
     *
     * @param  ClassLike  $class
     * @return list<New_|StaticCall>
     */
    private static function creationsIn(ClassLike $class): array
    {
        return [
            ...NodeIndex::findInstanceOf($class, New_::class),
            ...NodeIndex::findInstanceOf($class, StaticCall::class),
        ];
    }

    /**
     * Whether a state yields it: the one place where a command of another domain may be sent.
     */
    private static function isYieldedByState(ClassLike $class, string $className): bool
    {
        $isState = $class instanceof Class_ && $class->extends?->getLast() === self::STATE_CLASS;

        return $isState && str_ends_with($className, 'Command');
    }

    /**
     * Whether the class is a command or an event.
     */
    private static function isMessage(string $className): bool
    {
        return str_ends_with($className, 'Command') || str_contains($className, '\\Events\\');
    }

    /**
     * The domain of a full class name, empty outside every domain.
     */
    private static function domainOf(string $className): string
    {
        if (self::regexMatch(self::DOMAIN_NAMESPACE, $className, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A domain building another domain's command or event is found, and a state yielding one is not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a command and an event of another domain are found, also built through a static method, in a trait or kept in a variable; a write of its API, a command of its own and one a state yields are not',
                        [
                            'tests/Fixtures/ForeignMessages',
                        ],
                        [
                            "22\tShades builds Lamps's LightLampCommand",
                            "26\tShades builds Lamps's LampLit",
                            "24\tShades builds Lamps's LightLampCommand",
                            "13\tShades builds Lamps's LightLampCommand",
                        ],
                    ),
                ];
            }
        };
    }
}
