import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
const StopLeftoverProcessesPageController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopLeftoverProcessesPageController.url(args, options),
    method: 'post',
})

StopLeftoverProcessesPageController.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/leftovers/stop',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
StopLeftoverProcessesPageController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return StopLeftoverProcessesPageController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
StopLeftoverProcessesPageController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: StopLeftoverProcessesPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
const StopLeftoverProcessesPageControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StopLeftoverProcessesPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\StopLeftoverProcessesPageController::__invoke
* @see app/Http/Controllers/StopLeftoverProcessesPageController.php:16
* @route '/processes/runs/{run}/leftovers/stop'
*/
StopLeftoverProcessesPageControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: StopLeftoverProcessesPageController.url(args, options),
    method: 'post',
})

StopLeftoverProcessesPageController.form = StopLeftoverProcessesPageControllerForm

export default StopLeftoverProcessesPageController