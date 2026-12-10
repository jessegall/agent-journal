<?php

declare(strict_types=1);

use App\Engine\Domains\RebuiltDomainServiceProvider;
use App\Mcp\Providers\McpServiceProvider;
use App\Providers\AccessServiceProvider;
use App\Providers\ActorsServiceProvider;
use App\Providers\AgentsServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\AssignmentsServiceProvider;
use App\Providers\CommandBusServiceProvider;
use App\Providers\CommunicationServiceProvider;
use App\Providers\ConnectionsServiceProvider;
use App\Providers\CoreServiceProvider;
use App\Providers\DockerServiceProvider;
use App\Providers\DomainEventServiceProvider;
use App\Providers\DomainServiceProvider;
use App\Providers\EngineServiceProvider;
use App\Providers\FilesServiceProvider;
use App\Providers\HooksServiceProvider;
use App\Providers\NumbersServiceProvider;
use App\Providers\ProcessesServiceProvider;
use App\Providers\QueriesServiceProvider;
use App\Providers\RecordsServiceProvider;
use App\Providers\ReflectionServiceProvider;
use App\Providers\SettingsServiceProvider;
use App\Providers\SetupsServiceProvider;
use App\Providers\SharingServiceProvider;
use App\Providers\SkillsServiceProvider;
use App\Providers\StartPolicyServiceProvider;
use App\Providers\TextServiceProvider;
use App\Providers\TypeScriptServiceProvider;
use App\Providers\WebServiceProvider;

return [
    AppServiceProvider::class,
    ReflectionServiceProvider::class,
    FilesServiceProvider::class,
    DomainServiceProvider::class,
    SkillsServiceProvider::class,
    DomainEventServiceProvider::class,
    CoreServiceProvider::class,
    StartPolicyServiceProvider::class,
    SetupsServiceProvider::class,
    ActorsServiceProvider::class,
    AgentsServiceProvider::class,
    AssignmentsServiceProvider::class,
    RecordsServiceProvider::class,
    DockerServiceProvider::class,
    ConnectionsServiceProvider::class,
    CommunicationServiceProvider::class,
    TextServiceProvider::class,
    HooksServiceProvider::class,
    McpServiceProvider::class,
    CommandBusServiceProvider::class,
    EngineServiceProvider::class,
    QueriesServiceProvider::class,
    NumbersServiceProvider::class,
    SettingsServiceProvider::class,
    SharingServiceProvider::class,
    ProcessesServiceProvider::class,
    AccessServiceProvider::class,
    WebServiceProvider::class,
    TypeScriptServiceProvider::class,
    RebuiltDomainServiceProvider::class,
];
