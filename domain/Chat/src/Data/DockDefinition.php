<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Support\Reflection\Reflector;
use Domain\Chat\Contracts\Docking\Dockable\Dockable;
use Domain\Chat\Contracts\Docking\Dockable\DockableProvider;
use Domain\Chat\Exceptions\DockDefinitionInvalid;
use Domain\Chat\Support\Cards\DockIdentity;
use Spatie\LaravelData\Dto;

/**
 * One dockable type as its owner registered it: its type key, the class of its sources, the provider that reads
 * them in batches, and the presentations it offers.
 */
final class DockDefinition extends Dto
{
    public const string DEFAULT_PRESENTATION = 'default';

    /**
     * @param  class-string<Dockable>  $class
     * @param  class-string<DockableProvider>  $provider
     * @param  list<string>  $presentations
     */
    public function __construct(
        public readonly string $type,
        public readonly string $class,
        public readonly string $provider,
        public readonly array $presentations = [self::DEFAULT_PRESENTATION],
    ) {}

    public function identity(string $id): DockIdentity
    {
        return new DockIdentity($this->type, $id);
    }

    /**
     * @throws DockDefinitionInvalid
     */
    public function assertOwns(Dockable $source): void
    {
        if (Reflector::of($this->class)->asInstance($source)->isEmpty()) {
            throw DockDefinitionInvalid::notOwned($this->type, $source::class);
        }
    }
}
