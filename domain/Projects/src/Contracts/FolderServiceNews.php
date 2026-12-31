<?php

declare(strict_types=1);

namespace Domain\Projects\Contracts;

use Illuminate\Http\Request;

/**
 * What a domain sends the service of a linked folder along with the answer to its request for work.
 */
interface FolderServiceNews
{
    /**
     * The headers for the answer to the service's request; none while there is none to send. It reads no database, as
     * the service asks every two seconds.
     *
     * @param  Request  $request
     * @param  string  $projectId  the project of the folder the service asks for
     * @return array<string, string>
     */
    public function headersFor(Request $request, string $projectId): array;
}
