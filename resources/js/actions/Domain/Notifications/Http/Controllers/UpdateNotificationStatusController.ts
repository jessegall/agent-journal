import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationStatusController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateNotificationStatusController.php:27
* @route '/notifications/{notification}/status'
*/
const UpdateNotificationStatusController = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateNotificationStatusController.url(args, options),
    method: 'post',
})

UpdateNotificationStatusController.definition = {
    methods: ["post"],
    url: '/notifications/{notification}/status',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationStatusController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateNotificationStatusController.php:27
* @route '/notifications/{notification}/status'
*/
UpdateNotificationStatusController.url = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { notification: args }
    }

    if (Array.isArray(args)) {
        args = {
            notification: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        notification: args.notification,
    }

    return UpdateNotificationStatusController.definition.url
            .replace('{notification}', parsedArgs.notification.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationStatusController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateNotificationStatusController.php:27
* @route '/notifications/{notification}/status'
*/
UpdateNotificationStatusController.post = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateNotificationStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationStatusController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateNotificationStatusController.php:27
* @route '/notifications/{notification}/status'
*/
const UpdateNotificationStatusControllerForm = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateNotificationStatusController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Notifications\Http\Controllers\UpdateNotificationStatusController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateNotificationStatusController.php:27
* @route '/notifications/{notification}/status'
*/
UpdateNotificationStatusControllerForm.post = (args: { notification: string | number } | [notification: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateNotificationStatusController.url(args, options),
    method: 'post',
})

UpdateNotificationStatusController.form = UpdateNotificationStatusControllerForm

export default UpdateNotificationStatusController