<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar\String_;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every string, string part or heredoc of a file that names project code, such as 'App\Messages\Models\Message'.
 */
final class StringScan
{
    /**
     * @param  ParsedFile  $file
     * @param  ProjectRootList  $roots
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

            $line = $string->getStartLine();
            $name = ProjectRootList::withoutLeadingBackslash($string->value);

            $uses[] = new NameUse(
                $file->path,
                $line,
                $name,
                NameType::String,
            );
        }

        return $uses;
    }
}
