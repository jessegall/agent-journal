import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
import notifications from './notifications'
/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
export const send = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

send.definition = {
    methods: ["post"],
    url: '/communication/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
send.url = (options?: RouteQueryOptions) => {
    return send.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
send.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
const sendForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
sendForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: send.url(options),
    method: 'post',
})

send.form = sendForm

const communication = {
    send: Object.assign(send, send),
    notifications: Object.assign(notifications, notifications),
}

export default communication