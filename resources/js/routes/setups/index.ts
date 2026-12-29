import { queryParams, type RouteQueryOptions, type RouteDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\RecordSetupProgressController::__invoke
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
* @route '/setups/{setup}'
*/
update.post = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: update.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
export const done = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: done.url(args, options),
    method: 'get',
})

done.definition = {
    methods: ["get","head"],
    url: '/setups/{setup}/done',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
done.url = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return done.definition.url
            .replace('{setup}', parsedArgs.setup.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
done.get = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: done.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Setup\CompleteSetupController::__invoke
* @route '/setups/{setup}/done'
*/
done.head = (args: { setup: string | number } | [setup: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: done.url(args, options),
    method: 'head',
})

const setups = {
    update: Object.assign(update, update),
    done: Object.assign(done, done),
}

export default setups