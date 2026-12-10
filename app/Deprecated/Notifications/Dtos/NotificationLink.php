<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Dtos;

use App\Deprecated\Http\Navigation\Contracts\DeclaredPageCatalogue;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * What a target resolver answers for a target the actor may still see: its plain-text title and its address.
 *
 * @deprecated
 */
final class NotificationLink extends Dto
{
    public function __construct(
        public readonly string $title,
        public readonly string $url,
        #[Ulid]
        public readonly string|null $projectId = null,
    ) {}

    /**
     * A link to a declared page of the journal, under the title the notification shows.
     *
     * @param  array<string, string>  $arguments
     */
    public static function toPage(
        DeclaredPageCatalogue $pages,
        string $page,
        array $arguments,
        string $title,
        string|null $projectId = null,
    ): self {
        $url = $pages->addressOf($page, $arguments);

        return new self($title, $url, $projectId);
    }
}
