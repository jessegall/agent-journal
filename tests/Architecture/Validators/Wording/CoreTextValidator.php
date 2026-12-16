<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Rules over the text of every Core file: a desk is never an actor, no interface carries a binding, and Core names no
 * domain. Each fault is "line<TAB>rule".
 *
 * @extends CodeValidator<string>
 */
final readonly class CoreTextValidator extends CodeValidator
{
    /**
     * The implements actor.
     */
    public const string IMPLEMENTS_ACTOR = 'a service implements Actor (a service is not an actor)';

    /**
     * The binds interface.
     */
    public const string BINDS_INTERFACE = 'binds an interface with #[Bind]';

    /**
     * The names domain.
     */
    public const string NAMES_DOMAIN = 'names a domain from Core';

    /**
     * The actor library.
     */
    private const string ACTOR_LIBRARY = '/^final (readonly )?class \w*Desk\w* .*implements .*\bActor\b/';

    /**
     * The bind attribute.
     */
    private const string BIND_ATTRIBUTE = '/^#\[Bind\(/';

    /**
     * The interface line.
     */
    private const string INTERFACE_LINE = '/^interface /m';

    /**
     * The domain import.
     */
    private const string DOMAIN_IMPORT = '/^use Domain\\\\/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'core-text:1';
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $holdsInterface = self::regexMatch(self::INTERFACE_LINE, $file->code) === 1;
        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $number = $index + 1;

            foreach (self::rulesBrokenBy($line, $holdsInterface) as $rule) {
                $faults[] = "{$number}\t{$rule}";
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
        return 'Keep Core free of desks that are actors, bound interfaces and domain names.';
    }

    /**
     * @param  string  $line
     * @param  bool  $holdsInterface
     * @return list<string>
     */
    private static function rulesBrokenBy(string $line, bool $holdsInterface): array
    {
        $broken = [];

        if (self::regexMatch(self::ACTOR_LIBRARY, $line) === 1) {
            $broken[] = self::IMPLEMENTS_ACTOR;
        }

        if ($holdsInterface && self::regexMatch(self::BIND_ATTRIBUTE, $line) === 1) {
            $broken[] = self::BINDS_INTERFACE;
        }

        if (self::regexMatch(self::DOMAIN_IMPORT, $line) === 1) {
            $broken[] = self::NAMES_DOMAIN;
        }

        return $broken;
    }

    // ----------[ Tests ]----------

    /**
     * Rules over the text of every Core file: a desk is never an actor, no interface carries a binding, and Core names
     * no domain; ActorCategoryRuleTest keeps code from choosing by the type of actor. A planted file that breaks a rule is caught.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            public function test_core_keeps_every_rule(): void
            {
                $this->assertNoResults(self::validatorFaults(CoreTextValidator::class, 'app'));
            }

            /**
             * @param  string  $rule
             * @param  string  $source
             * @param  list<int>  $expectedLines
             */
            #[DataProvider('plantedFiles')]
            public function test_each_rule_catches_a_planted_counterexample(
                string $rule,
                string $source,
                array $expectedLines,
            ): void {
                $faults = new CoreTextValidator()->collect(ParsedFile::fromCode('planted.php', $source));
                $expected = array_map(fn (int $line) => "{$line}\t{$rule}", $expectedLines);

                $this->assertSame($expected, $faults);
            }

            /**
             * @return array<string, array{string, string, list<int>}>
             */
            public static function plantedFiles(): array
            {
                return [
                    'a service that is an actor' => [
                        CoreTextValidator::IMPLEMENTS_ACTOR,
                        <<<'TEXT'
                        <?php
                        final class Desk implements Actor
                        {
                        }
            
                        TEXT,
                        [
                            2,
                        ],
                    ],
                    'a bound interface' => [
                        CoreTextValidator::BINDS_INTERFACE,
                        <<<'TEXT'
                        <?php
                        #[Bind(Seats::class)]
                        interface SeatReader {}
            
                        TEXT,
                        [
                            2,
                        ],
                    ],
                    'a domain import' => [
                        CoreTextValidator::NAMES_DOMAIN,
                        <<<'TEXT'
                        <?php
                        use Domain\Chat\ChatDomain;
            
                        TEXT,
                        [
                            2,
                        ],
                    ],
                ];
            }
        };
    }
}
