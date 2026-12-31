<?php

declare(strict_types=1);

namespace Domain\Artifacts\Still;

use App\Engine\Options\Option;

/**
 * One walk over what a screen draws: the sizes found so far and the names it stands in.
 */
final class DrawnWalk
{
    /**
     * @var array<string, DrawnSize>
     */
    private array $sizes = [];

    /**
     * The id of each named element the walk is inside, by its key, the outermost first.
     *
     * @var array<string, string>
     */
    private array $path = [];

    /**
     * @param  array<string, StillElement>  $byId
     * @param  array<string, list<array{string, string}>>  $inherited  the markers around the element of each id
     * @param  LeftOut  $leftOut
     */
    public function __construct(
        public readonly array $byId,
        private readonly array $inherited,
        public readonly LeftOut $leftOut,
    ) {}

    /**
     * Whether a marker of the screen has the id.
     */
    public function isMarker(string $id): bool
    {
        return isset($this->byId[$id]) && $this->byId[$id]->name === 'marker';
    }

    /**
     * The markers the element with the id gets where it stands.
     */
    public function contextOf(string $id): DrawnContext
    {
        return DrawnContext::none()->with($this->inherited[$id], $this);
    }

    /**
     * The size found before for the key.
     *
     * @param  string  $key
     * @return Option<DrawnSize>
     */
    public function sizeOf(string $key): Option
    {
        return Option::fromValue($this->sizes[$key] ?? null);
    }

    /**
     * Keeps the size found for the key.
     */
    public function keep(string $key, DrawnSize $size): void
    {
        $this->sizes[$key] = $size;
    }

    /**
     * Steps into a named element; refused when the walk is inside it already, naming the ids of the circle.
     */
    public function enter(string $key, string $id): void
    {
        if (isset($this->path[$key])) {
            $from = (int) array_search($key, array_keys($this->path), true);
            $circle = array_values(array_slice($this->path, $from));

            throw new ScreenNotShown(NotShownReason::DrawsItself, $circle);
        }

        $this->path[$key] = $id;
    }

    /**
     * Steps out of the named element.
     */
    public function leave(string $key): void
    {
        unset($this->path[$key]);
    }

    /**
     * How many named elements the walk is inside.
     */
    public function depth(): int
    {
        return count($this->path);
    }
}
