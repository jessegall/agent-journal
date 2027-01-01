<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

/**
 * What the one who changes an image or a toolkit is kept to: nothing, or only adding built-in toolkits.
 */
final readonly class AgentLimit
{
    /**
     * @param  bool  $isLimited
     * @param  list<string>  $addable  the names that may be added, each as it has to be named
     */
    public function __construct(
        public bool $isLimited = false,
        public array $addable = [],
    ) {}

    /**
     * Whether the change of one list of toolkits into another is allowed: every name stays as it is, version included.
     *
     * @param  list<string>  $before  each by its key or pin
     * @param  list<string>  $after
     * @return bool
     */
    public function allows(array $before, array $after): bool
    {
        if (! $this->isLimited) {
            return true;
        }

        if (array_diff($before, $after) !== []) {
            return false;
        }

        return array_diff($after, $before, $this->addable) === [];
    }

    /**
     * The key of each name, which may pin a version.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    public static function keysOf(array $names): array
    {
        return array_values(array_unique(array_map(static fn (string $name): string => explode('@', $name)[0], $names)));
    }
}
