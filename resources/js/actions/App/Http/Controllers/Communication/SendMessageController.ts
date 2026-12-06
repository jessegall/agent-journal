import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
const SendMessageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendMessageController.url(options),
    method: 'post',
})

SendMessageController.definition = {
    methods: ["post"],
    url: '/communication/send',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
SendMessageController.url = (options?: RouteQueryOptions) => {
    return SendMessageController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
SendMessageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SendMessageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
const SendMessageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendMessageController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Communication\SendMessageController::__invoke
* @see app/Http/Controllers/Communication/SendMessageController.php:19
* @route '/communication/send'
*/
SendMessageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SendMessageController.url(options),
    method: 'post',
})

SendMessageController.form = SendMessageControllerForm

export default SendMessageController