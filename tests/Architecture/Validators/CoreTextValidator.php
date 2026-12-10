<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Rules over the text of every Core file: a desk is never an actor, no interface carries a binding, and Core names no
 * domain. Each fault is "line<TAB>rule".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class CoreTextValidator extends ArchitectureValidator
{
    public const string IMPLEMENTS_ACTOR = 'a service implements Actor (a service is not an actor)';

    public const string BINDS_INTERFACE = 'binds an interface with #[Bind]';

    public const string NAMES_DOMAIN = 'names a domain from Core';

    private const string ACTOR_DESK = '/^final (readonly )?class \w*Desk\w* .*implements .*\bActor\b/';

    private const string BIND_ATTRIBUTE = '/^#\[Bind\(/';

    private const string INTERFACE_LINE = '/^interface /m';

    private const string DOMAIN_IMPORT = '/^use Domain\\\\/';

    public function key(): string
    {
        return 'core-text:1';
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        return [base_path('app')];
    }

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

    public function message(): string
    {
        return 'Keep Core free of desks that are actors, bound interfaces and domain names.';
    }

    /**
     * @return list<string>
     */
    private static function rulesBrokenBy(string $line, bool $holdsInterface): array
    {
        $broken = [];

        if (self::regexMatch(self::ACTOR_DESK, $line) === 1) {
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
}
