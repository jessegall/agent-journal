import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:26
* @route '/notifications/unread'
*/
export const update = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/notifications/unread',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:26
* @route '/notifications/unread'
*/
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:26
* @route '/notifications/unread'
*/
update.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(options),
    method: 'post',
})

/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:26
* @route '/notifications/unread'
*/
const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(options),
    method: 'post',
})

/**
* @see \Domain\Notifications\Http\Controllers\UpdateUnreadNotificationsController::__invoke
* @see domain/Notifications/src/Http/Controllers/UpdateUnreadNotificationsController.php:26
* @route '/notifications/unread'
*/
updateForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(options),
    method: 'post',
})

update.form = updateForm

const unread = {
    update: Object.assign(update, update),
}

export default unread