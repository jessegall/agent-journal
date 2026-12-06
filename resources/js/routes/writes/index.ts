import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
export const receipt = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt.url(args, options),
    method: 'get',
})

receipt.definition = {
    methods: ["get","head"],
    url: '/writes/receipts/{key}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
receipt.url = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return receipt.definition.url
            .replace('{key}', parsedArgs.key.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
receipt.get = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
receipt.head = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: receipt.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
const receiptForm = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
receiptForm.get = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Receipts\WriteReceiptController::__invoke
* @see app/Http/Controllers/Receipts/WriteReceiptController.php:12
* @route '/writes/receipts/{key}'
*/
receiptForm.head = (args: { key: string | number } | [key: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: receipt.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

receipt.form = receiptForm

const writes = {
    receipt: Object.assign(receipt, receipt),
}

export default writes