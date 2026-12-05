<?php

declare(strict_types=1);

namespace Domain\Reporting;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Domain;
use App\Mcp\Contracts\McpToolProvider;
use App\Settings\Contracts\SettingsProvider;
use App\Support\Exports;
use Domain\Documents\DocumentsDomain;
use Domain\Reporting\Policies\ReporterRunPolicy;
use Domain\Reporting\Settings\ReporterSettings;

final class ReportingDomain extends Domain implements McpToolProvider, PolicyProvider, SettingsProvider
{
    /**
     * The name the journal acts under when it ends a reporter's run.
     */
    public const string JOURNAL_ENTRY = 'update report';

    public function description(): string
    {
        return 'An agent that reads what changed in the journal on a schedule and files an update report.';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [DocumentsDomain::class];
    }

    public function exports(): Exports
    {
        return Exports::make()->build();
    }

    public function mcpResources(): array
    {
        return [];
    }

    public function overviewContributions(): array
    {
        return [];
    }

    public function policies(): array
    {
        return [new PolicyDefinition(ReporterRunPolicy::class, [AccessType::Read, AccessType::Create])];
    }

    public function settings(): ReporterSettings
    {
        return new ReporterSettings();
    }
}
