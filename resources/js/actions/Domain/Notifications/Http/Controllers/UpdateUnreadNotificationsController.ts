import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:30
* @route '/notifications/unread'
*/
const UpdateUnreadNotificationsController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateUnreadNotificationsController.url(options),
    method: 'post',
})

UpdateUnreadNotificationsController.definition = {
    methods: ["post"],
    url: '/notifications/unread',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:30
* @route '/notifications/unread'
*/
UpdateUnreadNotificationsController.url = (options?: RouteQueryOptions) => {
    return UpdateUnreadNotificationsController.definition.url + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:30
* @route '/notifications/unread'
*/
UpdateUnreadNotificationsController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateUnreadNotificationsController.url(options),
    method: 'post',
})

export default UpdateUnreadNotificationsController