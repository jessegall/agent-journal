<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Deprecated\Http\Contracts\ListSubjectFact;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use Domain\Integrations\Enums\GithubImportStatus;

/**
 * Cloning a picked repository into a new project moved on: asked for, cloning, cloned or failed.
 *
 * @deprecated
 */
final readonly class GithubImportChanged implements ClientUpdate, IntegrationEvent, ListSubjectFact
{
    public function __construct(public string $importId, public GithubImportStatus $status) {}

    /**
     * The integrations page that follows the import, and the projects list a finished import adds to.
     */
    public function listSubjects(): iterable
    {
        yield ListSubject::of(PageData::Integrations);
        yield ListSubject::of(PageData::Projects);
    }
}
