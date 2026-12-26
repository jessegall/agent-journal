<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Toolkits\Http\Extensions\NewAgentImage;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Covers the image choice that Toolkits contributes to Chat.
 */
#[Tests(NewAgentImage::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class NewAgentImageTest extends EngineTestCase
{
    public function test_a_new_chat_offers_the_toolkit_image(): void
    {
        $this->actor();

        $this->get('/chats/new')->assertInertia(
            fn (AssertableInertia $page) => $page->where('form.choices', $this->hasImageChoice(...)),
        );
    }

    /**
     * Whether the new-agent form includes the image choice.
     *
     * @param  Collection<int, array{key: string}>  $choices
     * @return bool
     */
    private function hasImageChoice(Collection $choices): bool
    {
        return $choices->contains('key', 'image');
    }
}
