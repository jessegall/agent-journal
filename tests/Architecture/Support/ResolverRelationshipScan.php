<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<string> */
final readonly class ResolverRelationshipScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'resolver-relationship';
    }

    public function codeFiles(): array
    {
        return [__DIR__.'/ResolverRelationshipLayout.php', __DIR__.'/ResolverRelationshipRead.php'];
    }

    public function collect(ParsedFile $file): array
    {
        if (ResolverRelationshipLayout::loaded($file) === $file->code) {
            return [];
        }

        return ['Load the single relationship on the resolver and read the related property.'];
    }
}
