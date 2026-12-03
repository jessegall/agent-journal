import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
export const read = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(options),
    method: 'post',
})

read.definition = {
    methods: ["post"],
    url: '/communication/notifications/read',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
read.url = (options?: RouteQueryOptions) => {
    return read.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
read.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: read.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
const readForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkNotificationReadController.php:20
* @route '/communication/notifications/read'
*/
readForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: read.url(options),
    method: 'post',
})

read.form = readForm

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:18
* @route '/communication/notifications/read-all'
*/
export const readAll = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readAll.url(options),
    method: 'post',
})

readAll.definition = {
    methods: ["post"],
    url: '/communication/notifications/read-all',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:18
* @route '/communication/notifications/read-all'
*/
readAll.url = (options?: RouteQueryOptions) => {
    return readAll.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:18
* @route '/communication/notifications/read-all'
*/
readAll.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readAll.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:18
* @route '/communication/notifications/read-all'
*/
const readAllForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: readAll.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkAllNotificationsReadController::__invoke
* @see app/Http/Controllers/Communication/MarkAllNotificationsReadController.php:18
* @route '/communication/notifications/read-all'
*/
readAllForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: readAll.url(options),
    method: 'post',
})

readAll.form = readAllForm

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
export const readTarget = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readTarget.url(options),
    method: 'post',
})

readTarget.definition = {
    methods: ["post"],
    url: '/communication/notifications/read-target',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
readTarget.url = (options?: RouteQueryOptions) => {
    return readTarget.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
readTarget.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: readTarget.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
const readTargetForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: readTarget.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\MarkTargetNotificationReadController::__invoke
* @see app/Http/Controllers/Communication/MarkTargetNotificationReadController.php:21
* @route '/communication/notifications/read-target'
*/
readTargetForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: readTarget.url(options),
    method: 'post',
})

readTarget.form = readTargetForm

const notifications = {
    read: Object.assign(read, read),
    readAll: Object.assign(readAll, readAll),
    readTarget: Object.assign(readTarget, readTarget),
}

export default notifications