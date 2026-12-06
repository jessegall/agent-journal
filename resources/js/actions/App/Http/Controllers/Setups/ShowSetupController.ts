import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
const ShowSetupController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowSetupController.url(args, options),
    method: 'get',
})

ShowSetupController.definition = {
    methods: ["get","head"],
    url: '/setups/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
ShowSetupController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return ShowSetupController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
ShowSetupController.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ShowSetupController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
ShowSetupController.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ShowSetupController.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
const ShowSetupControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowSetupController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
ShowSetupControllerForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowSetupController.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setups\ShowSetupController::__invoke
* @see app/Http/Controllers/Setups/ShowSetupController.php:16
* @route '/setups/{run}'
*/
ShowSetupControllerForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ShowSetupController.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ShowSetupController.form = ShowSetupControllerForm

export default ShowSetupController