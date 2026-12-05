import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:20
* @route '/tasks'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
export const waits = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: waits.url(args, options),
    method: 'get',
})

waits.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
waits.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return waits.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
waits.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: waits.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
waits.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: waits.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
const waitsForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: waits.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
waitsForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: waits.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::waits
* @see domain/Tasks/src/Http/Controllers/TasksController.php:25
* @route '/tasks/{task}'
*/
waitsForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: waits.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

waits.form = waitsForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
const logsdb068c726963772d4bcc047a59002d37 = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: logsdb068c726963772d4bcc047a59002d37.url(args, options),
    method: 'get',
})

logsdb068c726963772d4bcc047a59002d37.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/logs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
logsdb068c726963772d4bcc047a59002d37.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return logsdb068c726963772d4bcc047a59002d37.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
logsdb068c726963772d4bcc047a59002d37.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: logsdb068c726963772d4bcc047a59002d37.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
logsdb068c726963772d4bcc047a59002d37.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: logsdb068c726963772d4bcc047a59002d37.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
const logsdb068c726963772d4bcc047a59002d37Form = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logsdb068c726963772d4bcc047a59002d37.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
logsdb068c726963772d4bcc047a59002d37Form.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logsdb068c726963772d4bcc047a59002d37.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs'
*/
logsdb068c726963772d4bcc047a59002d37Form.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logsdb068c726963772d4bcc047a59002d37.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

logsdb068c726963772d4bcc047a59002d37.form = logsdb068c726963772d4bcc047a59002d37Form
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
const logs9e4a5d70bdb4c3726ee515276c6b409f = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: logs9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

logs9e4a5d70bdb4c3726ee515276c6b409f.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/logs/{entry}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
logs9e4a5d70bdb4c3726ee515276c6b409f.url = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            task: args[0],
            entry: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
        entry: args.entry,
    }

    return logs9e4a5d70bdb4c3726ee515276c6b409f.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{entry}', parsedArgs.entry.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
logs9e4a5d70bdb4c3726ee515276c6b409f.get = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: logs9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
logs9e4a5d70bdb4c3726ee515276c6b409f.head = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: logs9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
const logs9e4a5d70bdb4c3726ee515276c6b409fForm = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logs9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
logs9e4a5d70bdb4c3726ee515276c6b409fForm.get = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logs9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:30
* @route '/tasks/{task}/logs/{entry}'
*/
logs9e4a5d70bdb4c3726ee515276c6b409fForm.head = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logs9e4a5d70bdb4c3726ee515276c6b409f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

logs9e4a5d70bdb4c3726ee515276c6b409f.form = logs9e4a5d70bdb4c3726ee515276c6b409fForm

/**
* Multiple routes resolve to \Domain\Tasks\Http\Controllers\TasksController::logs, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `logs['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const logs = {
    '/tasks/{task}/logs': logsdb068c726963772d4bcc047a59002d37,
    '/tasks/{task}/logs/{entry}': logs9e4a5d70bdb4c3726ee515276c6b409f,
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
export const proofs = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proofs.url(args, options),
    method: 'get',
})

proofs.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/proofs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
proofs.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return proofs.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
proofs.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proofs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
proofs.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: proofs.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
const proofsForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proofs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
proofsForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proofs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:35
* @route '/tasks/{task}/proofs'
*/
proofsForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proofs.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

proofs.form = proofsForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
export const comments = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

comments.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/comments',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
comments.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return comments.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
comments.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
comments.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: comments.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
const commentsForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: comments.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
commentsForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: comments.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:40
* @route '/tasks/{task}/comments'
*/
commentsForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: comments.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

comments.form = commentsForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
export const brief = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: brief.url(args, options),
    method: 'get',
})

brief.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/brief',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
brief.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { task: args }
    }

    if (Array.isArray(args)) {
        args = {
            task: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
    }

    return brief.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
brief.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: brief.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
brief.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: brief.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
const briefForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: brief.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
briefForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: brief.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:45
* @route '/tasks/{task}/brief'
*/
briefForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: brief.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

brief.form = briefForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
export const briefExcerpt = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: briefExcerpt.url(args, options),
    method: 'get',
})

briefExcerpt.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/brief/{excerpt}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
briefExcerpt.url = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            task: args[0],
            excerpt: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
        excerpt: args.excerpt,
    }

    return briefExcerpt.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{excerpt}', parsedArgs.excerpt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
briefExcerpt.get = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: briefExcerpt.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
briefExcerpt.head = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: briefExcerpt.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
const briefExcerptForm = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: briefExcerpt.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
briefExcerptForm.get = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: briefExcerpt.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::briefExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:50
* @route '/tasks/{task}/brief/{excerpt}'
*/
briefExcerptForm.head = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: briefExcerpt.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

briefExcerpt.form = briefExcerptForm

const TasksController = { index, waits, logs, proofs, comments, brief, briefExcerpt }

export default TasksController