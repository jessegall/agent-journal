<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Access\Data\ResourceRequest;
use App\Deprecated\Shell\Enums\ShellAccess;
use Spatie\LaravelData\Dto;

/**
 * One operation as a trusted adapter or owner declares it: where it comes from, its stable name, every access it
 * needs, the resources it acts on, its argument facts and the revision of its declaration.
 *
 * @deprecated
 */
final class AccessOperationDeclaration extends Dto
{
    /**
     * @param  list<ShellAccess>  $accessTypes
     * @param  list<ResourceRequest>  $resources
     * @param  list<string>  $arguments
     */
    public function __construct(
        public readonly string $surface,
        public readonly string $name,
        public readonly array $accessTypes,
        public readonly array $resources,
        public readonly array $arguments,
        public readonly int $declarationRevision,
    ) {}

    /**
     * Whether the operation only reads: it reads, searches or fetches, and changes nothing.
     */
    public function readsOnly(): bool
    {
        return $this->accessTypes !== [] && $this->accessesOnlyToRead();
    }

    private function accessesOnlyToRead(): bool
    {
        return array_all(
            $this->accessTypes,
            fn (ShellAccess $type) => in_array($type, [ShellAccess::Read, ShellAccess::Search, ShellAccess::Network], true),
        );
    }
}
