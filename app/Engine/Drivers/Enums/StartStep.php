<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What the start of an agent in a container or on a machine goes through before its answer comes, in this order.
 */
enum StartStep: string
{
    use ComparesSelf;

    /**
     * Only for an agent that a program on a machine of its user starts.
     */
    case WaitForMachine = 'machine';

    case WaitForPlace = 'place';
    case WaitForFolder = 'folder';
    case CopyProject = 'project';
    case BuildImage = 'image';
    case MakeContainer = 'container';
    case StartDriver = 'driver';
    case ReadPrompt = 'prompt';

    /**
     * Only while the provider keeps the agent waiting for its answer.
     */
    case WaitForProvider = 'provider';

    /**
     * Whether a start goes through this step only when it has to wait for it.
     */
    public function isPreparation(): bool
    {
        return $this->isOneOf(
            self::WaitForMachine,
            self::WaitForPlace,
            self::WaitForFolder,
            self::CopyProject,
            self::BuildImage,
            self::WaitForProvider,
        );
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
