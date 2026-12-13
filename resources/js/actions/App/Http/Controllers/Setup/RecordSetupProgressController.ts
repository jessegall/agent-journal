import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
* @see app/Http/Controllers/Setup/RecordSetupProgressController.php:30
* @route '/setups/{setup}'
*/
const RecordSetupProgressController = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordSetupProgressController.url(args, options),
    method: 'post',
})

RecordSetupProgressController.definition = {
    methods: ["post"],
    url: '/setups/{setup}',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
* @see app/Http/Controllers/Setup/RecordSetupProgressController.php:30
* @route '/setups/{setup}'
*/
RecordSetupProgressController.url = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return RecordSetupProgressController.definition.url
            .replace('{setup}', parsedArgs.setup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
* @see app/Http/Controllers/Setup/RecordSetupProgressController.php:30
* @route '/setups/{setup}'
*/
RecordSetupProgressController.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: RecordSetupProgressController.url(args, options),
    method: 'post',
})

export default RecordSetupProgressController