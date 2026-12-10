<?php

declare(strict_types=1);

namespace App\Agents\Inputs\Dtos;

use App\Access\Data\ResourceRequest;
use App\Access\Dtos\AccessOperationDeclaration;
use App\Support\Files\Enums\FileOperation;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class FileChange extends Dto
{
    public const string SURFACE = 'file';

    public const int DECLARATION_REVISION = 1;

    public function __construct(
        public readonly string $path,
        public readonly FileOperation $operation,
    ) {}

    /**
     * The change as the operation an access policy decides: its file operation on its workspace path.
     */
    public function asOperation(): AccessOperationDeclaration
    {
        $name = sprintf('file:%s', $this->operation->value);

        return new AccessOperationDeclaration(
            self::SURFACE,
            $name,
            $this->operation->accessTypes(),
            [ResourceRequest::path($this->path)],
            [$this->path],
            self::DECLARATION_REVISION,
        );
    }
}
