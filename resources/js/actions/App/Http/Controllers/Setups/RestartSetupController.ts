import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see app/Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
const RestartSetupController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RestartSetupController.url(args, options),
    method: 'post',
})

RestartSetupController.definition = {
    methods: ["post"],
    url: '/setups/{run}/restart',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see app/Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
RestartSetupController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RestartSetupController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see app/Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
RestartSetupController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RestartSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see app/Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
const RestartSetupControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RestartSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\RestartSetupController::__invoke
* @see app/Http/Controllers/Setups/RestartSetupController.php:20
* @route '/setups/{run}/restart'
*/
RestartSetupControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: RestartSetupController.url(args, options),
    method: 'post',
})

RestartSetupController.form = RestartSetupControllerForm

export default RestartSetupController