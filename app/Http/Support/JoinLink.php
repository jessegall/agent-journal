<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * The link an added user chooses their password with. It works for a week and until they joined; the settings give a
 * fresh one each time they are opened.
 */
final readonly class JoinLink
{
    /**
     * The days.
     */
    private const int DAYS = 7;

    public function __construct(private UrlGenerator $urls) {}

    /**
     * The whole link, for the owner to send.
     */
    public function to(User $user): string
    {
        return $this->urls->to($this->signed('join', $user));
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
