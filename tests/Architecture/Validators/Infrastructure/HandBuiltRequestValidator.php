<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The texts that hold the first line of an HTTP request or of its answer, which the HTTP client writes and reads. Each
 * fault is "<path from the project>\t<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class HandBuiltRequestValidator extends CodeValidator
{
    /**
     * The end of a request's first line, or the whole first line of an answer.
     */
    private const string FIRST_LINE = '~(?:^|\s)HTTP/\d(?:\.\d)?(?:\s\d{3}[^\r\n]*\r\n|\r\n|$)~D';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'hand-built-requests:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $faults = [];

        $texts = [
            ...NodeIndex::findInstanceOf($file->statements, String_::class),
            ...NodeIndex::findInstanceOf($file->statements, InterpolatedStringPart::class),
        ];

        foreach ($texts as $text) {
            if (self::regexMatch(self::FIRST_LINE, $text->value) === 1) {
                $faults[] = "{$path}\t{$text->getStartLine()}";
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'Send the request with the HTTP client (Illuminate\Http\Client\Factory), also over a unix socket, and fake its answer in a test.';
    }

    // ----------[ Tests ]----------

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
                $written = 'tests/Fixtures/HandBuiltRequests/WrittenRequest.php';

                return [
                    new FixtureCase(
                        'a request and an answer written as text fail',
                        [$written],
                        ["{$written}\t17", "{$written}\t26", "{$written}\t18"],
                    ),
                    new FixtureCase('a request sent by the client passes', ['tests/Fixtures/HandBuiltRequests/ClientRequest.php'], []),
                ];
            }
        };
    }
}
