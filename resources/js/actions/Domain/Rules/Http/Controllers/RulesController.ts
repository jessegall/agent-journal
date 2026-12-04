import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
const RulesController20e331f1c1a0df463f86305a40b59f54 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RulesController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

RulesController20e331f1c1a0df463f86305a40b59f54.definition = {
    methods: ["get","head"],
    url: '/rules',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
RulesController20e331f1c1a0df463f86305a40b59f54.url = (options?: RouteQueryOptions) => {
    return RulesController20e331f1c1a0df463f86305a40b59f54.definition.url + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
RulesController20e331f1c1a0df463f86305a40b59f54.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RulesController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
RulesController20e331f1c1a0df463f86305a40b59f54.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RulesController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
const RulesController20e331f1c1a0df463f86305a40b59f54Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
RulesController20e331f1c1a0df463f86305a40b59f54Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesController20e331f1c1a0df463f86305a40b59f54.url(options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules'
*/
RulesController20e331f1c1a0df463f86305a40b59f54Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesController20e331f1c1a0df463f86305a40b59f54.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RulesController20e331f1c1a0df463f86305a40b59f54.form = RulesController20e331f1c1a0df463f86305a40b59f54Form
/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
const RulesControllerccda14571d197a94a30496bf413fa222 = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RulesControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

RulesControllerccda14571d197a94a30496bf413fa222.definition = {
    methods: ["get","head"],
    url: '/rules/{rule}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
RulesControllerccda14571d197a94a30496bf413fa222.url = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { rule: args }
    }

    if (Array.isArray(args)) {
        args = {
            rule: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        rule: args.rule,
    }

    return RulesControllerccda14571d197a94a30496bf413fa222.definition.url
            .replace('{rule}', parsedArgs.rule.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
RulesControllerccda14571d197a94a30496bf413fa222.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RulesControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
RulesControllerccda14571d197a94a30496bf413fa222.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RulesControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
const RulesControllerccda14571d197a94a30496bf413fa222Form = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
RulesControllerccda14571d197a94a30496bf413fa222Form.get = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesControllerccda14571d197a94a30496bf413fa222.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Rules\Http\Controllers\RulesController::__invoke
* @see domain/Rules/src/Http/Controllers/RulesController.php:16
* @route '/rules/{rule}'
*/
RulesControllerccda14571d197a94a30496bf413fa222Form.head = (args: { rule: string | number } | [rule: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RulesControllerccda14571d197a94a30496bf413fa222.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RulesControllerccda14571d197a94a30496bf413fa222.form = RulesControllerccda14571d197a94a30496bf413fa222Form

/**
* Multiple routes resolve to \Domain\Rules\Http\Controllers\RulesController::RulesController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `RulesController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const RulesController = {
    '/rules': RulesController20e331f1c1a0df463f86305a40b59f54,
    '/rules/{rule}': RulesControllerccda14571d197a94a30496bf413fa222,
}

export default RulesController