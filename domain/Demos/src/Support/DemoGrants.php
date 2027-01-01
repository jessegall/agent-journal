<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use App\Engine\Attributes\RawData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Demos\Models\Demo;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * The grants of the cookies demos are opened with, kept by their digest for as long as a run may last.
 */
#[RawData('What the cache keeps of a grant, in plain values.')]
final readonly class DemoGrants
{
    private const int SECRET_LENGTH = 43;

    public function __construct(private Repository $cache, private Encrypter $encrypter) {}

    /**
     * Keeps the grant and gives the secret of its cookie, kept nowhere else.
     */
    public function keep(DemoGrant $grant): string
    {
        $secret = Str::random(self::SECRET_LENGTH);

        $kept = [
            'demo' => $grant->demoId,
            'run' => $grant->runNumber,
            'actor' => $grant->actorId,
            'session' => $this->encrypter->encrypt($grant->sessionId),
        ];

        $this->cache->put($this->keyOf($secret), $kept, now()->addHours(Demo::MAXIMUM_RUN_HOURS));

        return $secret;
    }

    /**
     * The grant of the secret; none when there is none or it is over.
     *
     * @param  string  $secret
     * @return Option<DemoGrant>
     */
    public function find(#[SensitiveParameter] string $secret): Option
    {
        $kept = $this->cache->get($this->keyOf($secret));

        if (! is_array($kept)) {
            return new None();
        }

        $sessionId = (string) $this->encrypter->decrypt((string) $kept['session']);

        return new Some(new DemoGrant((string) $kept['demo'], (int) $kept['run'], (string) $kept['actor'], $sessionId));
    }

    /**
     * @param  string  $secret
     * @return string
     */
    private function keyOf(#[SensitiveParameter] string $secret): string
    {
        return 'demos:grant:'.hash('sha256', $secret);
    }
}
