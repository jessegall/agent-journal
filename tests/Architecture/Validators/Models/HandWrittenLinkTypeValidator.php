<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model's link type is its morph alias, worked out from its namespace and never written by hand: no code outside the
 * tests names a link type constant or registers one in a provider. Each fault is "path:line" of the text.
 *
 * @extends CodeValidator<string>
 */
final readonly class HandWrittenLinkTypeValidator extends CodeValidator
{
    /**
     * What naming a core model's link type by hand looks like: a constant or a registration in a provider.
     */
    private const string HAND_WRITTEN = '/const string LINK_TYPE|\$links->register\(|Relation::morphMap\(\[/';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'hand-written-link-type:1';
    }

    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain']);
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);

        if (self::regexMatch('#(?:^|/)tests/#', $relative) === 1) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            if (self::regexMatch(self::HAND_WRITTEN, $line) === 1) {
                $faults[] = $relative.':'.($index + 1).':'.trim($line);
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Let MorphAliases give the link type: ';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a link type constant under the tests folder is not judged', ['tests/Fixtures/HandWrittenLinkTypeValidator/Registers.php'], [])];
            }
        };
    }
}
