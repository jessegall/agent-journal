<?php

declare(strict_types=1);

namespace App\Agents\Inputs\Data;

use App\Access\Data\Operation;
use App\Access\Data\ResourceRequest;
use App\Support\Files\Enums\FileOperation;
use Spatie\LaravelData\Dto;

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
    public function asOperation(): Operation
    {
        return new Operation(
            self::SURFACE,
            sprintf('file:%s', $this->operation->value),
            $this->operation->accessTypes(),
            [ResourceRequest::path($this->path)],
            [$this->path],
            self::DECLARATION_REVISION,
        );
    }
}
