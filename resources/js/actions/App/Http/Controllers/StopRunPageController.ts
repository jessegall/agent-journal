import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
const StopRunPageController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopRunPageController.url(args, options),
    method: 'post',
})

StopRunPageController.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
StopRunPageController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StopRunPageController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
StopRunPageController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopRunPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
const StopRunPageControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StopRunPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopRunPageController::__invoke
* @see app/Http/Controllers/StopRunPageController.php:19
* @route '/processes/runs/{run}/stop'
*/
StopRunPageControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StopRunPageController.url(args, options),
    method: 'post',
})

StopRunPageController.form = StopRunPageControllerForm

export default StopRunPageController