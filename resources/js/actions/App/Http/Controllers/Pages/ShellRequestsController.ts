import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/processes',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::index
* @see app/Http/Controllers/Pages/ShellRequestsController.php:17
* @route '/processes'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
export const show = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/processes/requests/{request}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
show.url = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { request: args }
    }

    if (Array.isArray(args)) {
        args = {
            request: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        request: args.request,
    }

    return show.definition.url
            .replace('{request}', parsedArgs.request.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
show.get = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
show.head = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
const showForm = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
showForm.get = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Pages\ShellRequestsController::show
* @see app/Http/Controllers/Pages/ShellRequestsController.php:22
* @route '/processes/requests/{request}'
*/
showForm.head = (args: { request: string | number } | [request: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const ShellRequestsController = { index, show }

export default ShellRequestsController