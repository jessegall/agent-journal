<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Concerns\StandsByItself;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Override;

/**
 * The place in the side navigation of the rows a source makes of its records.
 */
final readonly class NavigationRows implements NavigationEntry
{
    use StandsByItself;

    /**
     * @param  string  $key  the key of the source
     * @param  bool  $isInSidebar  false for rows an extension hides, which are not read either
     */
    public function __construct(public string $key, public bool $isInSidebar = true) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return $this->key;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function leadingIcon(): Option
    {
        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hiding(array $keys): self
    {
        return clone ($this, ['isInSidebar' => $this->isInSidebar && ! in_array($this->key, $keys, true)]);
    }
}
