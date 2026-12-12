import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
export const update = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

update.definition = {
    methods: ["post"],
    url: '/setups/{setup}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
update.url = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return update.definition.url
            .replace('{setup}', parsedArgs.setup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
update.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
const updateForm = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\UpdateSetupRunController::__invoke
* @see Http/Controllers/Setup/UpdateSetupRunController.php:32
* @route '/setups/{setup}'
*/
updateForm.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: update.url(args, options),
    method: 'post',
})

update.form = updateForm

const setups = {
    update: Object.assign(update, update),
}

export default setups