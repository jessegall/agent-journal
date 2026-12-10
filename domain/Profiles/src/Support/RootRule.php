<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\ResourceRequest;
use App\Deprecated\Access\Enums\ResourceType;
use App\Deprecated\Shell\Enums\ShellAccess;
use Domain\Profiles\Exceptions\ProfileProposalRefused;
use ValueError;

/**
 * One access on one root path, as a proposal names it: delete:. for the working folder, edit:.scratch below it.
 *
 * @deprecated
 */
final readonly class RootRule
{
    public function __construct(
        public ShellAccess $access,
        public string $root,
    ) {}

    /**
     * @throws ProfileProposalRefused
     */
    public static function parse(string $text): self
    {
        $pieces = explode(':', $text, 2);

        try {
            if (self::hasAccessSuffix($pieces)) {
                return new self(ShellAccess::from($pieces[0]), $pieces[1]);
            }

            throw ProfileProposalRefused::rootRule($text);
        } catch (ValueError $cause) {
            throw ProfileProposalRefused::rootRule($text, previous: $cause);
        }
    }

    public function isSameAs(self $other): bool
    {
        return $this->access === $other->access && $this->root === $other->root;
    }

    /**
     * Whether the root is a file no profile may touch.
     */
    public function isProtected(): bool
    {
        $root = ResourceRequest::from(['type' => ResourceType::Path, 'target' => $this->root])->normalisedPath();

        return array_any(
            AccessPolicy::PROTECTED_PATHS,
            fn (string $protected) => $root === $protected || str_ends_with($root, '/'.$protected),
        );
    }

    /** @param  array<array-key, mixed>  $pieces */
    private static function hasAccessSuffix(array $pieces): bool
    {
        return count($pieces) === 2 && $pieces[1] !== '';
    }
}
