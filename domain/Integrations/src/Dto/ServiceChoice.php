<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\Http\Dialogs\GitlabDialog;
use Domain\Integrations\Http\Dialogs\GitServerDialog;
use Domain\Integrations\Http\Dialogs\SentryDialog;
use Domain\Integrations\Http\Dialogs\ServiceSourceDialog;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Services\GitServerVersionControl;

/**
 * Something a user can connect: what it is called, and the dialog that starts it.
 */
final class ServiceChoice extends JournalDto
{
    private function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly Icon $icon,
        public readonly string $line,
        public readonly DialogReferenceData $dialog,
    ) {}

    /**
     * Connecting an account of the service.
     */
    public static function ofService(IntegrationManifestData $service): self
    {
        return new self($service->key, $service->name, $service->icon(), $service->line(), $service->connectDialog());
    }

    /**
     * Connecting a Sentry.
     */
    public static function ofSentry(): self
    {
        return new self(
            'sentry',
            __('integrations.sentry.name'),
            Icon::Sentry,
            __('integrations.sentry.choice_line'),
            DialogReferenceData::to(SentryDialog::class),
        );
    }

    /**
     * Connecting an account of GitLab.
     */
    public static function ofGitlab(): self
    {
        return new self(
            GitlabVersionControl::KEY,
            GitlabVersionControl::NAME,
            Icon::Branch,
            __('integrations.gitlab.line'),
            DialogReferenceData::to(GitlabDialog::class),
        );
    }

    /**
     * Connecting an account on a Git server.
     */
    public static function ofGitServer(): self
    {
        return new self(
            GitServerVersionControl::KEY,
            __('integrations.git_server.name'),
            Icon::Branch,
            __('integrations.git_server.line'),
            DialogReferenceData::to(GitServerDialog::class),
        );
    }

    /**
     * Describing a service of one's own with the source.
     */
    public static function ofSource(IntegrationSource $source): self
    {
        return new self(
            $source->value,
            $source->label(),
            Icon::Connections,
            $source->line(),
            DialogReferenceData::forRecord(ServiceSourceDialog::class, $source->value),
        );
    }
}
