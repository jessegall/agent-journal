<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;
use Override;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of the page about the image of one profile.
 */
final class ImageRequest extends RecordRequest
{
    /**
     * The profile the address names; not found when it does not exist or no user can choose it.
     */
    #[Override]
    public function record(): ProfileResource
    {
        return $this->makeApi(ProfilesApi::class)->find($this->recordId())->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The route value that holds the profile's id.
     */
    #[Override]
    protected function routeParameter(): string
    {
        return 'profile';
    }
}
