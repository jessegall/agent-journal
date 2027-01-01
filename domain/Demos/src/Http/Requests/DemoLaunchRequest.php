<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Requests;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Authorization\RecordAuthorizer;
use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Demos\Contracts\DemoRunContract;
use Domain\Demos\Contracts\DemoRuns;
use Domain\Demos\Models\Demo;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A request about the demo its address names by its slug; who may not work in its project gets the missing page.
 */
#[Scoped]
abstract class DemoLaunchRequest extends FormRequest
{
    /**
     * The demo and its newest run; not found when there is none for the signed-in actor.
     */
    public function demo(): DemoRunContract
    {
        return once(function (): DemoRunContract {
            $demo = app(DemoRuns::class)->findBySlug((string) $this->route('slug'))
                ->filter(fn (DemoRunContract $demo): bool => $this->allows(Authorize::Read, $demo->demoId));

            return $demo->getOrThrow(new NotFoundHttpException());
        });
    }

    /**
     * Whether the signed-in actor may start and stop the demo.
     */
    public function manages(): bool
    {
        return $this->allows(Authorize::Update, $this->demo()->demoId);
    }

    /**
     * A page request has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @param  Authorize  $ability
     * @param  string  $demoId
     * @return bool
     */
    private function allows(Authorize $ability, string $demoId): bool
    {
        $actor = app(CurrentActor::class)->actor();

        return app(RecordAuthorizer::class)->allows($actor, new Policy(Demo::class, $ability), $demoId);
    }
}
