<?php

declare(strict_types=1);

namespace Tests\Support\Seeding;

use App\Projects\Contracts\HostAddresses;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Fixtures\Connections\RecordedHostAddresses;

/**
 * A provider's side of a git read or an identity read, played from a recording of the real provider: its resolver
 * answers the recorded addresses, and each request the recorded answer, read from
 * resources/recordings/providers/<provider>/<git-read or identity>.
 */
trait PlaysProviderRecordings
{
    private const string PROVIDER_RECORDINGS = 'resources/recordings/providers';

    /**
     * Answers the provider's resolver and its git reads from its recording.
     */
    public function playGitReadsOf(string $provider): self
    {
        $folder = base_path(self::PROVIDER_RECORDINGS."/{$provider}/git-read");
        $this->playAddressesOf($folder);

        Http::fake(function (Request $request) use ($folder) {
            $operation = str_ends_with((string) parse_url($request->url(), PHP_URL_PATH), '/info/refs')
                ? 'discovery'
                : 'upload-pack';
            $answer = json_decode((string) file_get_contents("{$folder}/{$operation}/answer.json"), true, flags: JSON_THROW_ON_ERROR);

            return Http::response(
                (string) file_get_contents("{$folder}/{$operation}/answer.bin"),
                200,
                ['Content-Type' => $answer['content_type']],
            );
        });

        return $this;
    }

    /**
     * Answers the provider's resolver and its account address from its recording, as for a token it accepts.
     */
    public function playIdentityOf(string $provider): self
    {
        $folder = base_path(self::PROVIDER_RECORDINGS."/{$provider}/identity");
        $this->playAddressesOf($folder);
        $answer = json_decode((string) file_get_contents("{$folder}/answer.json"), true, flags: JSON_THROW_ON_ERROR);

        Http::fake(fn () => Http::response($answer['body'], $answer['status']));

        return $this;
    }

    private function playAddressesOf(string $folder): void
    {
        $addresses = json_decode((string) file_get_contents("{$folder}/addresses.json"), true, flags: JSON_THROW_ON_ERROR);
        $this->app->instance(HostAddresses::class, new RecordedHostAddresses($addresses['host'], $addresses['addresses']));
    }
}
