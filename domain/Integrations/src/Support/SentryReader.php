<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Options\Some;
use Domain\Integrations\Data\ServiceReadingData;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Exceptions\SpecificationRefused;

/**
 * Reads what a Sentry offers: the tools of an MCP address, such as that of sentry.io, or the actions of your own server.
 */
final readonly class SentryReader
{
    /**
     * The actions the journal offers on a server, which has no MCP address of its own.
     */
    private const string ACTIONS = 'domain/Integrations/resources/services/sentry.json';

    /**
     * The path at which every Sentry says without a sign-in which version of its actions it has.
     */
    private const string VERSION_PATH = '/api/0/';

    public function __construct(
        private ServiceReader $services,
        private SpecificationDownloader $downloads,
        private JournalFilesystem $files,
    ) {}

    /**
     * The Sentry at the address.
     */
    public function read(string $address): ServiceReadingData
    {
        if (self::isMcpAddress($address)) {
            return $this->services->readServer($address)->named(__('integrations.sentry.name'));
        }

        $this->assertSentry($address);

        $actions = $this->files->get(base_path(self::ACTIONS));

        return $this->services->readSpecification($actions, new Some($address));
    }

    /**
     * Whether the address is that of an MCP server, behind which the name of an organization and a project may stand.
     */
    private static function isMcpAddress(string $address): bool
    {
        $parts = explode('/', (string) parse_url($address, PHP_URL_PATH));

        return in_array('mcp', $parts, true);
    }

    /**
     * Refuses an address at which no Sentry answers.
     */
    private function assertSentry(string $address): void
    {
        try {
            $answer = json_decode($this->downloads->textAt($address.self::VERSION_PATH), associative: true);
        } catch (SpecificationRefused $failed) {
            throw ServiceDraftRefused::noSentry($failed);
        } catch (PublicAddressRefused $refused) {
            throw ServiceDraftRefused::notPublic($refused);
        }

        if (! is_array($answer) || ! isset($answer['version'])) {
            throw ServiceDraftRefused::noSentry();
        }
    }
}
