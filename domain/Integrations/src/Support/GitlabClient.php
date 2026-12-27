<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Integrations\Contracts\RepositoryListReader;
use Domain\Integrations\Dto\ServiceRequest;
use Domain\Integrations\Dto\ServiceServer;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use SensitiveParameter;

/**
 * Reads from the API of a GitLab server whose a key is, how far it reaches and which projects it reads, and makes a
 * project there.
 */
final readonly class GitlabClient
{
    private const string API = '/api/v4';

    /**
     * The path of the key a request signs in with.
     */
    private const string OWN_KEY = '/personal_access_tokens/self';

    /**
     * The most projects GitLab gives in one answer.
     */
    private const int PROJECTS_PER_PAGE = 100;

    /**
     * The lowest role in a project that may push: Developer.
     */
    private const int PUSHING_ROLE = 30;

    private const string PUBLIC = 'public';

    private const string PRIVATE = 'private';

    /**
     * What GitLab says at a name that is not free.
     */
    private const string TAKEN = 'taken';

    public function __construct(private ServiceTransport $transport) {}

    /**
     * What GitLab answers to the question who the key is of, whatever its status.
     */
    public function userOf(string $server, #[SensitiveParameter] string $key): Response
    {
        return $this->responseTo($server, ServiceRequest::record('/user'), $key);
    }

    /**
     * What GitLab keeps of the key itself, such as its scopes and the day it ends; empty at a server that is too old to
     * say it.
     *
     * @param  string  $server
     * @param  string  $key
     * @return array<array-key, mixed>
     */
    public function keyRecordOf(string $server, #[SensitiveParameter] string $key): array
    {
        $response = $this->responseTo($server, ServiceRequest::record(self::OWN_KEY), $key);

        if (! $response->successful()) {
            return [];
        }

        return $this->valuesOf($server, $response);
    }

    /**
     * The values of an answer; refused as a wrong answer when it holds no JSON.
     *
     * @param  string  $server
     * @param  Response  $response
     * @return array<array-key, mixed>
     */
    public function valuesOf(string $server, Response $response): array
    {
        return $this->transport->valuesOf(ServiceServer::at($server), $response);
    }

    /**
     * The projects the user of the key is a member of, the last changed first, page after page until the last one or
     * the most that are listed; refused when the key may not list them.
     *
     * @param  string  $server
     * @param  string  $key
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    public function projectsOf(string $server, #[SensitiveParameter] string $key): array
    {
        $listed = [];
        $page = 1;

        do {
            $answered = $this->projectPage($server, $key, $page);
            $listed = [...$listed, ...$answered];
            $page++;
        } while (count($answered) === self::PROJECTS_PER_PAGE && count($listed) < RepositoryListReader::COUNT_LIMIT);

        return $listed;
    }

    /**
     * Makes an empty project of the name for the user of the key and gives its path; refused when the user has one of
     * that name already, and when the key may not make one.
     */
    public function createProject(
        string $server,
        #[SensitiveParameter] string $key,
        string $name,
        bool $isPrivate,
    ): string {
        $values = [
            'name' => $name,
            'path' => $name,
            'visibility' => $isPrivate ? self::PRIVATE : self::PUBLIC,
            'initialize_with_readme' => false,
        ];

        $response = $this->transport->send(
            ServiceServer::at($server),
            IntegrationClient::RECORD_BYTE_LIMIT,
            static fn (PendingRequest $request): Response => $request->withToken($key)
                ->post(self::API.'/projects', $values),
        );

        if (! $response->successful()) {
            throw self::refusalOf($response, $name);
        }

        $made = $this->valuesOf($server, $response);

        return $this->pathOf($server, $made);
    }

    /**
     * One page of the projects the user of the key is a member of.
     *
     * @param  string  $server
     * @param  string  $key
     * @param  int  $page
     * @return list<array{full_name: string, private: bool, updated_at: string, can_push: bool}>
     */
    private function projectPage(string $server, #[SensitiveParameter] string $key, int $page): array
    {
        $read = ServiceRequest::list('/projects', [
            'membership' => 'true',
            'order_by' => 'last_activity_at',
            'per_page' => self::PROJECTS_PER_PAGE,
            'page' => $page,
        ]);

        $response = $this->responseTo($server, $read, $key);

        throw_unless($response->successful(), IntegrationAccountRefused::tokenRefused($server));

        $listed = array_values($this->valuesOf($server, $response));

        return array_map($this->projectOf($server, ?), $listed);
    }

    /**
     * One listed project; refused as a wrong answer when it does not have the values of one.
     *
     * @param  string  $server
     * @param  mixed  $project
     * @return array{full_name: string, private: bool, updated_at: string, can_push: bool}
     */
    private function projectOf(string $server, mixed $project): array
    {
        $changedAt = data_get($project, 'last_activity_at');

        throw_unless(is_string($changedAt), IntegrationAccountRefused::unusableResponse($server));

        $path = $this->pathOf($server, $project);

        return [
            'full_name' => "{$server}/{$path}",
            'private' => data_get($project, 'visibility') !== self::PUBLIC,
            'updated_at' => $changedAt,
            'can_push' => self::canPushTo($project),
        ];
    }

    /**
     * Whether the role of the user in the project, or in its group, may push.
     */
    private static function canPushTo(mixed $project): bool
    {
        $roles = [
            data_get($project, 'permissions.project_access.access_level'),
            data_get($project, 'permissions.group_access.access_level'),
        ];

        $known = array_filter($roles, is_int(...));

        return $known === [] || max($known) >= self::PUSHING_ROLE;
    }

    /**
     * The path of the project with its groups; refused as a wrong answer without one.
     */
    private function pathOf(string $server, mixed $project): string
    {
        $path = data_get($project, 'path_with_namespace');

        throw_unless(is_string($path), IntegrationAccountRefused::unusableResponse($server));

        return $path;
    }

    /**
     * What GitLab answers to a read with the key.
     */
    private function responseTo(string $server, ServiceRequest $read, #[SensitiveParameter] string $key): Response
    {
        return $this->transport->send(
            ServiceServer::at($server),
            $read->byteLimit,
            static fn (PendingRequest $request): Response => $request->withToken($key)
                ->get(self::API.$read->path, $read->query),
        );
    }

    /**
     * Why GitLab did not make the project of the name.
     */
    private static function refusalOf(Response $response, string $name): RepositoryPublicationRefused
    {
        if ($response->badRequest() && str_contains($response->body(), self::TAKEN)) {
            return RepositoryPublicationRefused::nameTaken($name);
        }

        return RepositoryPublicationRefused::notAllowed();
    }
}
