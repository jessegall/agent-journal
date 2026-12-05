import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
const SequencesController59e1f123bb6d7061f1bdfef2cf6c031e = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url(options),
    method: 'get',
})

SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.definition = {
    methods: ["get","head"],
    url: '/sequences',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url = (options?: RouteQueryOptions) => {
    return SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
const SequencesController59e1f123bb6d7061f1bdfef2cf6c031eForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
SequencesController59e1f123bb6d7061f1bdfef2cf6c031eForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences'
*/
SequencesController59e1f123bb6d7061f1bdfef2cf6c031eForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SequencesController59e1f123bb6d7061f1bdfef2cf6c031e.form = SequencesController59e1f123bb6d7061f1bdfef2cf6c031eForm
/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
const SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url(options),
    method: 'get',
})

SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.definition = {
    methods: ["get","head"],
    url: '/sequences/new',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url = (options?: RouteQueryOptions) => {
    return SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.definition.url + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url(options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
const SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2eForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2eForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url(options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/new'
*/
SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2eForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e.form = SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2eForm
/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
const SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url(args, options),
    method: 'get',
})

SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.definition = {
    methods: ["get","head"],
    url: '/sequences/{sequence}/edit',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
const SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3aForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3aForm.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}/edit'
*/
SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3aForm.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a.form = SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3aForm
/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
const SequencesControllerfa01d23aac262d66da061ad8f067e44a = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesControllerfa01d23aac262d66da061ad8f067e44a.url(args, options),
    method: 'get',
})

SequencesControllerfa01d23aac262d66da061ad8f067e44a.definition = {
    methods: ["get","head"],
    url: '/sequences/{sequence}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
SequencesControllerfa01d23aac262d66da061ad8f067e44a.url = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { sequence: args }
    }

    if (Array.isArray(args)) {
        args = {
            sequence: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        sequence: args.sequence,
    }

    return SequencesControllerfa01d23aac262d66da061ad8f067e44a.definition.url
            .replace('{sequence}', parsedArgs.sequence.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
SequencesControllerfa01d23aac262d66da061ad8f067e44a.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SequencesControllerfa01d23aac262d66da061ad8f067e44a.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
SequencesControllerfa01d23aac262d66da061ad8f067e44a.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SequencesControllerfa01d23aac262d66da061ad8f067e44a.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
const SequencesControllerfa01d23aac262d66da061ad8f067e44aForm = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerfa01d23aac262d66da061ad8f067e44a.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
SequencesControllerfa01d23aac262d66da061ad8f067e44aForm.get = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerfa01d23aac262d66da061ad8f067e44a.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Sequences\Http\Controllers\SequencesController::__invoke
* @see domain/Sequences/src/Http/Controllers/SequencesController.php:15
* @route '/sequences/{sequence}'
*/
SequencesControllerfa01d23aac262d66da061ad8f067e44aForm.head = (args: { sequence: string | number } | [sequence: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SequencesControllerfa01d23aac262d66da061ad8f067e44a.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SequencesControllerfa01d23aac262d66da061ad8f067e44a.form = SequencesControllerfa01d23aac262d66da061ad8f067e44aForm

/**
* Multiple routes resolve to \Domain\Sequences\Http\Controllers\SequencesController::SequencesController, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `SequencesController['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
const SequencesController = {
    '/sequences': SequencesController59e1f123bb6d7061f1bdfef2cf6c031e,
    '/sequences/new': SequencesControllerdf7fd0dd19c66bad63f17c12390c9d2e,
    '/sequences/{sequence}/edit': SequencesControllerf29c44df0a0145fcc2dc07f58ffb0f3a,
    '/sequences/{sequence}': SequencesControllerfa01d23aac262d66da061ad8f067e44a,
}

export default SequencesController