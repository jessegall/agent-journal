<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The components a file names by a literal path: through relativeComponent('...'), owned by the file's own domain or
 * core, or through new PageComponentData(owner, '...'), with the owner written out ('' for core).
 *
 * @extends ArchitectureValidator<array{owner: string|null, path: string}>
 */
final readonly class PageComponentScan extends ArchitectureValidator
{
    private const string RELATIVE = '/relativeComponent\(\s*\'([^\']+)\'\s*\)/';

    private const string WRITTEN = '/new PageComponentData\(\s*(null|\'[^\']*\')\s*,\s*\'([^\']+)\'\s*\)/';

    public function key(): string
    {
        return 'page-components-1';
    }

    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(self::RELATIVE, $file->code, $relative);
        self::regexMatchAll(self::WRITTEN, $file->code, $written, PREG_SET_ORDER);

        $byNamedDomain = array_map(self::ownedByTheFile(...), $relative[1]);
        $byWrittenOwner = array_map(self::ownedAsWritten(...), $written);

        return array_values([...$byNamedDomain, ...$byWrittenOwner]);
    }

    /**
     * @return array{owner: null, path: string}
     */
    private static function ownedByTheFile(string $path): array
    {
        return ['owner' => null, 'path' => $path];
    }

    /**
     * @param  array<int, string>  $match
     * @return array{owner: string, path: string}
     */
    private static function ownedAsWritten(array $match): array
    {
        $owner = $match[1] === 'null' ? '' : trim($match[1], "'");

        return ['owner' => $owner, 'path' => $match[2]];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a misspelt owner and a missing file are reported', ['tests/Fixtures/PageComponents'], [['owner' => null, 'path' => 'pages/MissingReader'], ['owner' => 'Notes', 'path' => 'pages/NoteReader'], ['owner' => 'notes', 'path' => 'pages/NoteReader']])];
    }
}
