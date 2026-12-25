<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The request of the page with the dashboard of a plugin for one project.
 */
#[Scoped]
final class ProjectDashboardRequest extends ProjectPluginRequest
{
    /**
     * The name in the address of the page inside the dashboard.
     */
    public const string PAGE = 'page';

    /**
     * What the name of such a page has to be.
     */
    public const array PAGE_RULES = ['sometimes', 'string', 'max:200'];

    /**
     * @return array<string, list<mixed>>
     */
    #[Override]
    public function rules(): array
    {
        return [self::PAGE => self::PAGE_RULES];
    }

    /**
     * The page that is open; none for the first one.
     *
     * @return Option<string>
     */
    public function pageKey(): Option
    {
        return Option::fromValue($this->validated(self::PAGE));
    }
}
