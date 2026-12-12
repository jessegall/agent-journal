import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
const UpdateSetupRunController = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateSetupRunController.url(args, options),
    method: 'post',
})

UpdateSetupRunController.definition = {
    methods: ["post"],
    url: '/setups/{setup}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
UpdateSetupRunController.url = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { setup: args }
    }

    if (Array.isArray(args)) {
        args = {
            setup: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        setup: args.setup,
    }

    return UpdateSetupRunController.definition.url
            .replace('{setup}', parsedArgs.setup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
UpdateSetupRunController.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateSetupRunController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
const UpdateSetupRunControllerForm = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateSetupRunController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
UpdateSetupRunControllerForm.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateSetupRunController.url(args, options),
    method: 'post',
})

UpdateSetupRunController.form = UpdateSetupRunControllerForm

export default UpdateSetupRunController