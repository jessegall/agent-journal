import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
const MarkNotificationReadController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkNotificationReadController.url(options),
    method: 'post',
})

MarkNotificationReadController.definition = {
    methods: ["post"],
    url: '/communication/notifications/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
MarkNotificationReadController.url = (options?: RouteQueryOptions) => {
    return MarkNotificationReadController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
MarkNotificationReadController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkNotificationReadController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
const MarkNotificationReadControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MarkNotificationReadController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
MarkNotificationReadControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MarkNotificationReadController.url(options),
    method: 'post',
})

MarkNotificationReadController.form = MarkNotificationReadControllerForm

export default MarkNotificationReadController