import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
const CleanRunPageController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CleanRunPageController.url(args, options),
    method: 'post',
})

CleanRunPageController.definition = {
    methods: ["post"],
    url: '/processes/runs/{run}/clean',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
CleanRunPageController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CleanRunPageController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
CleanRunPageController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CleanRunPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
const CleanRunPageControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CleanRunPageController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\CleanRunPageController::__invoke
* @see app/Http/Controllers/CleanRunPageController.php:19
* @route '/processes/runs/{run}/clean'
*/
CleanRunPageControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CleanRunPageController.url(args, options),
    method: 'post',
})

CleanRunPageController.form = CleanRunPageControllerForm

export default CleanRunPageController