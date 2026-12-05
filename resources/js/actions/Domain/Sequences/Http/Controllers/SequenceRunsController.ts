import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
const SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874 = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url(options),
    method: 'get',
})

SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.definition = {
    methods: ["get","head"],
    url: '/sequences/runs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url = (options?: RouteQueryOptions) => {
    return SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
const SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874Form = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874Form.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs'
*/
SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874Form.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874.form = SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874Form
/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
const SequenceRunsControllerd2121293117812f9119c68d15a871dec = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequenceRunsControllerd2121293117812f9119c68d15a871dec.url(args, options),
    method: 'get',
})

SequenceRunsControllerd2121293117812f9119c68d15a871dec.definition = {
    methods: ["get","head"],
    url: '/sequences/runs/{run}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
SequenceRunsControllerd2121293117812f9119c68d15a871dec.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SequenceRunsControllerd2121293117812f9119c68d15a871dec.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
SequenceRunsControllerd2121293117812f9119c68d15a871dec.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequenceRunsControllerd2121293117812f9119c68d15a871dec.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
SequenceRunsControllerd2121293117812f9119c68d15a871dec.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SequenceRunsControllerd2121293117812f9119c68d15a871dec.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
const SequenceRunsControllerd2121293117812f9119c68d15a871decForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequenceRunsControllerd2121293117812f9119c68d15a871dec.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
SequenceRunsControllerd2121293117812f9119c68d15a871decForm.get = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequenceRunsControllerd2121293117812f9119c68d15a871dec.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequenceRunsController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequenceRunsController.php:16
* @route '/sequences/runs/{run}'
*/
SequenceRunsControllerd2121293117812f9119c68d15a871decForm.head = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequenceRunsControllerd2121293117812f9119c68d15a871dec.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SequenceRunsControllerd2121293117812f9119c68d15a871dec.form = SequenceRunsControllerd2121293117812f9119c68d15a871decForm

/**
* Multiple routes resolve to \Domain\Sequences\Http\Controllers\SequenceRunsController::SequenceRunsController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `SequenceRunsController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const SequenceRunsController = {
    '/sequences/runs': SequenceRunsControlleraa0bc09cdb4bda1e335e41118b338874,
    '/sequences/runs/{run}': SequenceRunsControllerd2121293117812f9119c68d15a871dec,
}

export default SequenceRunsController