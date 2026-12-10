<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Deprecated\Access\Dtos\AccessOperationDeclaration;
use App\Deprecated\Sessions\Concerns\IncludesProfileContent;
use App\Deprecated\Sessions\Dtos\ProfileContent;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use App\Deprecated\Sessions\Data\ProcessGrant;

/**
 * One immutable revision of a profile as a start reads it: its type, instructions, default model, skill lists and
 * start policy. A null skill allowlist means every applicable skill; an empty one means none.
 *
 * @deprecated
 */
final class ProfileSnapshot extends Data
{
    use IncludesProfileContent;

    public function __construct(
        public readonly StartProfileKey $key,
        public readonly int $revision,
        #[Hidden]
        public readonly ProfileContent $content,
    ) {}

    /**
     * What this revision lets a start run, from its access declaration.
     */
    public function processGrants(): ProcessGrant
    {
        return $this->start->access->processes;
    }

    public function allowsOperation(AccessOperationDeclaration $operation): bool
    {
        return $this->start->allowsOperation($operation);
    }

    /**
     * Whether the profile's start policy refuses this operation or read by name, whatever else grants it.
     */
    public function deniesOperation(string $name): bool
    {
        return in_array($name, $this->start->access->denials, true);
    }
}
