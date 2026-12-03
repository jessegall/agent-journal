import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
const MarkTargetNotificationReadController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkTargetNotificationReadController.url(options),
    method: 'post',
})

MarkTargetNotificationReadController.definition = {
    methods: ["post"],
    url: '/communication/notifications/read-target',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
MarkTargetNotificationReadController.url = (options?: RouteQueryOptions) => {
    return MarkTargetNotificationReadController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
MarkTargetNotificationReadController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: MarkTargetNotificationReadController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
const MarkTargetNotificationReadControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MarkTargetNotificationReadController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
MarkTargetNotificationReadControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: MarkTargetNotificationReadController.url(options),
    method: 'post',
})

MarkTargetNotificationReadController.form = MarkTargetNotificationReadControllerForm

export default MarkTargetNotificationReadController