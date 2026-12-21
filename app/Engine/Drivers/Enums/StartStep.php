<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the start of an agent in a container goes through before its answer comes, in this order.
 */
enum StartStep: string
{
    use ComparesSelf;

    case CopyProject = 'project';
    case BuildImage = 'image';
    case MakeContainer = 'container';
    case StartDriver = 'driver';
    case ReadPrompt = 'prompt';

    /**
     * Whether the step makes something before the turn itself can start, so a start may wait for it, or never needs it.
     */
    public function isPreparation(): bool
    {
        return $this->isOneOf(self::CopyProject, self::BuildImage);
    }

    /**
     * The step with every step after it, in their order.
     *
     * @return list<self>
     */
    public function andLater(): array
    {
        return array_slice(self::cases(), (int) array_search($this, self::cases(), true));
    }

    /**
     * Whether the other step goes before this one.
     */
    public function comesAfter(self $other): bool
    {
        return array_search($this, self::cases(), true) > array_search($other, self::cases(), true);
    }
}
