import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see app/Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
const CompleteSetupController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CompleteSetupController.url(args, options),
    method: 'post',
})

CompleteSetupController.definition = {
    methods: ["post"],
    url: '/setups/{run}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see app/Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
CompleteSetupController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return CompleteSetupController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see app/Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
CompleteSetupController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CompleteSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see app/Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
const CompleteSetupControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CompleteSetupController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\CompleteSetupController::__invoke
* @see app/Http/Controllers/Setups/CompleteSetupController.php:20
* @route '/setups/{run}/finish'
*/
CompleteSetupControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CompleteSetupController.url(args, options),
    method: 'post',
})

CompleteSetupController.form = CompleteSetupControllerForm

export default CompleteSetupController