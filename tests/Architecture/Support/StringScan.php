<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every string, string part or heredoc of a file that names project code, such as 'App\Messages\Models\Message'.
 */
final class StringScan
{
    /**
     * @return list<NameUse>
     */
    public static function of(ParsedFile $file, ProjectRootList $roots): array
    {
        $uses = [];

        $strings = [
            ...NodeIndex::findInstanceOf($file->statements, String_::class),
            ...NodeIndex::findInstanceOf($file->statements, InterpolatedStringPart::class),
        ];

        foreach ($strings as $string) {
            if (! $roots->startsWithProjectNamespace($string->value)) {
                continue;
            }

            $startLine = $string->getStartLine();
            $withoutLeadingBackslash = ProjectRootList::withoutLeadingBackslash($string->value);
            $uses[] = new NameUse(
                $file->path,
                $startLine,
                $withoutLeadingBackslash,
                NameType::String,
            );
        }

        return $uses;
    }
}
