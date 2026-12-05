import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see app/Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
const OpenSetupController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSetupController.url(args, options),
    method: 'post',
})

OpenSetupController.definition = {
    methods: ["post"],
    url: '/setups/{run}/open',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see app/Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
OpenSetupController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return OpenSetupController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see app/Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
OpenSetupController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: OpenSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see app/Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
const OpenSetupControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: OpenSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\OpenSetupController::__invoke
* @see app/Http/Controllers/Setups/OpenSetupController.php:20
* @route '/setups/{run}/open'
*/
OpenSetupControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: OpenSetupController.url(args, options),
    method: 'post',
})

OpenSetupController.form = OpenSetupControllerForm

export default OpenSetupController