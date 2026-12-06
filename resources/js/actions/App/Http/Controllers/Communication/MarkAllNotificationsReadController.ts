import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:20
* @route '/communication/notifications/read-all'
*/
const MarkAllNotificationsReadController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkAllNotificationsReadController.url(options),
    method: 'post',
})

MarkAllNotificationsReadController.definition = {
    methods: ["post"],
    url: '/communication/notifications/read-all',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:20
* @route '/communication/notifications/read-all'
*/
MarkAllNotificationsReadController.url = (options?: RouteQueryOptions) => {
    return MarkAllNotificationsReadController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:20
* @route '/communication/notifications/read-all'
*/
MarkAllNotificationsReadController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkAllNotificationsReadController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:20
* @route '/communication/notifications/read-all'
*/
const MarkAllNotificationsReadControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MarkAllNotificationsReadController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:20
* @route '/communication/notifications/read-all'
*/
MarkAllNotificationsReadControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MarkAllNotificationsReadController.url(options),
    method: 'post',
})

MarkAllNotificationsReadController.form = MarkAllNotificationsReadControllerForm

export default MarkAllNotificationsReadController