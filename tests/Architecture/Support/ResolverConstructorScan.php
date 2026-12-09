<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Whether a file's constructor is written as ResolverConstructorFormat writes it: one finding for a file the
 * format would change.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ResolverConstructorScan extends ArchitectureValidator
{
    public const string FINDING = 'the constructor is not formatted';

    public function key(): string
    {
        return 'resolver-constructors';
    }

    public function codeFiles(): array
    {
        return [__DIR__.'/ResolverConstructorFormat.php', __DIR__.'/BoundIdScopeLayout.php'];
    }

    public function collect(ParsedFile $file): array
    {
        return ResolverConstructorFormat::formatted($file) === $file->code ? [] : [self::FINDING];
    }
}
