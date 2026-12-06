<?php

declare(strict_types=1);

namespace App\Drivers;

use Illuminate\Container\Attributes\Config;

final readonly class AgentContainerAddress
{
    public const string JOURNAL_HOST = 'journal';

    public const string JOURNAL_URL = 'http://'.self::JOURNAL_HOST.':54700';

    public function __construct(#[Config('journal.docker.journal_address')]
        private string $address) {}

    /**
     * @return array<string, string>
     */
    public function hosts(): array
    {
        return [self::JOURNAL_HOST => $this->address];
    }

    public function urlFor(string $path): string
    {
        return self::JOURNAL_URL.$path;
    }
}
