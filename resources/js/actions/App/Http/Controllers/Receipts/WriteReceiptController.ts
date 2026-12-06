import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
const WriteReceiptController = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: WriteReceiptController.url(args, options),
    method: 'get',
})

WriteReceiptController.definition = {
    methods: ["get","head"],
    url: '/writes/receipts/{key}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
WriteReceiptController.url = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { key: args }
    }

    if (Array.isArray(args)) {
        args = {
            key: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        key: args.key,
    }

    return WriteReceiptController.definition.url
            .replace('{key}', parsedArgs.key.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
WriteReceiptController.get = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: WriteReceiptController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
WriteReceiptController.head = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: WriteReceiptController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
const WriteReceiptControllerForm = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: WriteReceiptController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
WriteReceiptControllerForm.get = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: WriteReceiptController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
WriteReceiptControllerForm.head = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: WriteReceiptController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

WriteReceiptController.form = WriteReceiptControllerForm

export default WriteReceiptController