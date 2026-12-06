import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see app/Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
const DismissSetupController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DismissSetupController.url(args, options),
    method: 'post',
})

DismissSetupController.definition = {
    methods: ["post"],
    url: '/setups/{run}/dismiss',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see app/Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
DismissSetupController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return DismissSetupController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see app/Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
DismissSetupController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: DismissSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see app/Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
const DismissSetupControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DismissSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\DismissSetupController::__invoke
* @see app/Http/Controllers/Setups/DismissSetupController.php:20
* @route '/setups/{run}/dismiss'
*/
DismissSetupControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: DismissSetupController.url(args, options),
    method: 'post',
})

DismissSetupController.form = DismissSetupControllerForm

export default DismissSetupController