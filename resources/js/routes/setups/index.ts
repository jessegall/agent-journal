import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
* @see app/Http/Controllers/Setup/RecordSetupProgressController.php:30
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
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
* @see app/Http/Controllers/Setup/RecordSetupProgressController.php:30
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
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
* @see app/Http/Controllers/Setup/RecordSetupProgressController.php:30
* @route '/setups/{setup}'
*/
update.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

const setups = {
    update: Object.assign(update, update),
}

export default setups