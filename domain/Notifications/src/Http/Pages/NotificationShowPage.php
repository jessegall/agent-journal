<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Domain\Notifications\Http\Requests\NotificationRequest;
use Domain\Notifications\Http\Requests\NotificationShowRequest;
use Domain\Notifications\Models\Notification;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One notification beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(NotificationShowRequest::class)]
#[Policy(Notification::class, Authorize::Read)]
#[Route('/notifications/{notification}', 'notifications.show')]
final class NotificationShowPage extends NotificationsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(NotificationRequest::class)]
    public NotificationRequest $request;

    #[RecordReader(NotificationRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
