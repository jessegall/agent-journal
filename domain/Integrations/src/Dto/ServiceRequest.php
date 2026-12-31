<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalDto;
use Domain\Integrations\Support\IntegrationClient;

/**
 * A read the journal requests from a service: the path, its query and the most bytes its answer may have.
 */
final class ServiceRequest extends JournalDto
{
    /**
     * @param  string  $path
     * @param  int  $byteLimit
     * @param  array<string, int|string>  $query
     */
    public function __construct(
        public readonly string $path,
        public readonly int $byteLimit,
        #[RawData('the query of a request as the agent gave it')]
        public readonly array $query = [],
    ) {}

    /**
     * A read of one record, such as an identity or a repository.
     */
    public static function record(string $path): self
    {
        return new self($path, IntegrationClient::RECORD_BYTE_LIMIT);
    }

    /**
     * A read of a list of records with its query.
     *
     * @param  string  $path
     * @param  array<string, int|string>  $query
     * @return self
     */
    public static function list(string $path, array $query): self
    {
        return new self($path, IntegrationClient::LIST_BYTE_LIMIT, $query);
    }
}
