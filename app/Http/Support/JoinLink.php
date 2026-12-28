<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Updates\NetworkAddress;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The link an added user chooses their password with. It works for a week and until they joined; the settings give a
 * fresh one each time they are opened.
 */
final readonly class JoinLink
{
    private const int DAYS = 7;

    /**
     * The hosts only the machine of the journal itself reaches it at.
     */
    private const array LOCAL_HOSTS = ['localhost', '127.0.0.1'];

    public function __construct(private UrlGenerator $urls, private NetworkAddress $network) {}

    /**
     * The whole link, for the owner to send. One made on the machine of the journal starts at the address on the home
     * network while that is open, as nobody else reaches it at localhost.
     */
    public function to(User $user): string
    {
        $path = $this->signed('join', $user);

        if (! $this->isAskedOnOwnMachine()) {
            return $this->urls->to($path);
        }

        return $this->network->opened()
            ->map(static fn (string $address): string => rtrim($address, '/').$path)
            ->getOrCall(fn (): string => $this->urls->to($path));
    }

    /**
     * Whether the owner has the journal open on the machine it runs on.
     */
    private function isAskedOnOwnMachine(): bool
    {
        $host = parse_url($this->urls->to('/'), PHP_URL_HOST);

        return in_array($host, self::LOCAL_HOSTS, true);
    }

    /**
     * Where the page of the link sends the password.
     */
    public function sendsTo(User $user): string
    {
        return $this->signed('join.store', $user);
    }

    /**
     * The signed address of the route for the user, which ends after some days.
     *
     * @param  string  $route
     * @param  User  $user
     * @return string
     */
    private function signed(string $route, User $user): string
    {
        $end = CarbonImmutable::now()->addDays(self::DAYS);

        // Signed without the host, as a proxy may pass the journal another one than users type.
        return $this->urls->temporarySignedRoute($route, $end, ['user' => $user->id], absolute: false);
    }
}
