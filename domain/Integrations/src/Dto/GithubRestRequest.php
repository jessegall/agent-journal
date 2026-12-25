<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Enums\GithubRestForm;
use stdClass;

/**
 * A request to GitHub's REST API as the journal sends it: what an agent wrote is in it only where it was judged.
 */
final class GithubRestRequest extends JournalDto
{
    /**
     * What GitHub is requested to give as records.
     */
    public const string RECORDS = 'application/vnd.github+json';

    /**
     * @param  GithubRestRoute  $route
     * @param  string  $method
     * @param  string  $address
     * @param  Option<RepositoryAddress>  $repository  none for a request that is about no single one
     * @param  string  $rest  what follows the repository in the address, as it was written
     * @param  string  $accept
     * @param  stdClass  $values  the fields of a change
     * @param  Option<SentFile>  $file
     */
    public function __construct(
        public readonly GithubRestRoute $route,
        public readonly string $method,
        public readonly string $address,
        public readonly Option $repository = new None(),
        public readonly string $rest = '',
        public readonly string $accept = self::RECORDS,
        public readonly stdClass $values = new stdClass(),
        public readonly Option $file = new None(),
    ) {}

    /**
     * Whether it only reads.
     */
    public function isRead(): bool
    {
        return $this->method === 'GET';
    }

    /**
     * Whether it sends a file of a release.
     */
    public function isUpload(): bool
    {
        return $this->file->isDefined();
    }

    /**
     * What it gives in the place of a record; none for a record.
     *
     * @return Option<GithubRestForm>
     */
    public function form(): Option
    {
        $isFile = $this->route->isOf(GithubRestForm::File);

        if ($this->accept === self::RECORDS && ! $isFile) {
            return new None();
        }

        return $this->route->form;
    }
}
