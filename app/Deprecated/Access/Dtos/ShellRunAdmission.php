<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use App\Deprecated\Shell\Commands\OpenShellRequest\OpenShellRequestCommand;
use Spatie\LaravelData\Dto;
use App\Deprecated\Access\Dtos\AccessAdmissionResult;

/**
 * The answer to a shell line asked to run, with the reader requests its admitted checks still need opened.
 *
 * @deprecated
 */
final class ShellRunAdmission extends Dto
{
    /**
     * @param  list<OpenShellRequestCommand>  $readerRequests
     */
    public function __construct(
        public readonly AccessAdmissionResult $result,
        public readonly array $readerRequests = [],
    ) {}

    public static function decided(AccessAdmissionResult $result): self
    {
        return new self($result);
    }
}
