import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::list
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks'
*/
listForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

list.form = listForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
export const task = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task.url(args, options),
    method: 'get',
})

task.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
task.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return task.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
task.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
task.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: task.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
const taskForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
taskForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:27
* @route '/tasks/{task}'
*/
taskForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

task.form = taskForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
export const logs = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: logs.url(args, options),
    method: 'get',
})

logs.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/logs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
logs.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return logs.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
logs.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: logs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
logs.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: logs.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
const logsForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
logsForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::logs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs'
*/
logsForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: logs.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

logs.form = logsForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
* @route '/tasks/{task}/proofs'
*/
proofs.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: proofs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
* @route '/tasks/{task}/proofs'
*/
proofs.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: proofs.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
* @route '/tasks/{task}/proofs'
*/
const proofsForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proofs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
* @route '/tasks/{task}/proofs'
*/
proofsForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: proofs.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::proofs
* @see domain/Tasks/src/Http/Controllers/TasksController.php:37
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
* @route '/tasks/{task}/comments'
*/
comments.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: comments.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
* @route '/tasks/{task}/comments'
*/
comments.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: comments.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
* @route '/tasks/{task}/comments'
*/
const commentsForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: comments.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
* @route '/tasks/{task}/comments'
*/
commentsForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: comments.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::comments
* @see domain/Tasks/src/Http/Controllers/TasksController.php:42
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
* @route '/tasks/{task}/brief'
*/
brief.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: brief.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
* @route '/tasks/{task}/brief'
*/
brief.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: brief.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
* @route '/tasks/{task}/brief'
*/
const briefForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: brief.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
* @route '/tasks/{task}/brief'
*/
briefForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: brief.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::brief
* @see domain/Tasks/src/Http/Controllers/TasksController.php:47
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
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
export const taskExcerpt = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: taskExcerpt.url(args, options),
    method: 'get',
})

taskExcerpt.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/brief/{excerpt}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
taskExcerpt.url = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions) => {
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

    return taskExcerpt.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{excerpt}', parsedArgs.excerpt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
taskExcerpt.get = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: taskExcerpt.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
taskExcerpt.head = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: taskExcerpt.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
const taskExcerptForm = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taskExcerpt.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
taskExcerptForm.get = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taskExcerpt.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskExcerpt
* @see domain/Tasks/src/Http/Controllers/TasksController.php:52
* @route '/tasks/{task}/brief/{excerpt}'
*/
taskExcerptForm.head = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taskExcerpt.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

taskExcerpt.form = taskExcerptForm

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
export const taskEntry = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: taskEntry.url(args, options),
    method: 'get',
})

taskEntry.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/logs/{entry}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
taskEntry.url = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions) => {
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

    return taskEntry.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{entry}', parsedArgs.entry.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
taskEntry.get = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: taskEntry.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
taskEntry.head = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: taskEntry.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
const taskEntryForm = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taskEntry.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
taskEntryForm.get = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taskEntry.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::taskEntry
* @see domain/Tasks/src/Http/Controllers/TasksController.php:32
* @route '/tasks/{task}/logs/{entry}'
*/
taskEntryForm.head = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taskEntry.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

taskEntry.form = taskEntryForm

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:33
* @route '/tasks/create'
*/
export const createTask = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createTask.url(options),
    method: 'post',
})

createTask.definition = {
    methods: ["post"],
    url: '/tasks/create',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:33
* @route '/tasks/create'
*/
createTask.url = (options?: RouteQueryOptions) => {
    return createTask.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:33
* @route '/tasks/create'
*/
createTask.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createTask.url(options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:33
* @route '/tasks/create'
*/
const createTaskForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createTask.url(options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:33
* @route '/tasks/create'
*/
createTaskForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: createTask.url(options),
    method: 'post',
})

createTask.form = createTaskForm

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
export const start = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

start.definition = {
    methods: ["post"],
    url: '/tasks/{task}/start',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
start.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return start.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
start.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
const startForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\StartTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/StartTaskPageController.php:17
* @route '/tasks/{task}/start'
*/
startForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: start.url(args, options),
    method: 'post',
})

start.form = startForm

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
export const block = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: block.url(args, options),
    method: 'post',
})

block.definition = {
    methods: ["post"],
    url: '/tasks/{task}/block',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
block.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return block.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
block.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: block.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
const blockForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: block.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\BlockTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/BlockTaskPageController.php:17
* @route '/tasks/{task}/block'
*/
blockForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: block.url(args, options),
    method: 'post',
})

block.form = blockForm

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
export const cancel = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancel.url(args, options),
    method: 'post',
})

cancel.definition = {
    methods: ["post"],
    url: '/tasks/{task}/cancel',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
cancel.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return cancel.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
cancel.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: cancel.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
const cancelForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancel.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CancelTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CancelTaskPageController.php:17
* @route '/tasks/{task}/cancel'
*/
cancelForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: cancel.url(args, options),
    method: 'post',
})

cancel.form = cancelForm

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
export const finish = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finish.url(args, options),
    method: 'post',
})

finish.definition = {
    methods: ["post"],
    url: '/tasks/{task}/finish',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
finish.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return finish.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
finish.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: finish.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
const finishForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: finish.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\FinishTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/FinishTaskPageController.php:17
* @route '/tasks/{task}/finish'
*/
finishForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: finish.url(args, options),
    method: 'post',
})

finish.form = finishForm

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
export const addWait = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: addWait.url(args, options),
    method: 'post',
})

addWait.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
addWait.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return addWait.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
addWait.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: addWait.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
const addWaitForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: addWait.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\AddTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/AddTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits'
*/
addWaitForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: addWait.url(args, options),
    method: 'post',
})

addWait.form = addWaitForm

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
export const removeWait = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: removeWait.url(args, options),
    method: 'post',
})

removeWait.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits/remove',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
removeWait.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return removeWait.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
removeWait.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: removeWait.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
const removeWaitForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: removeWait.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\RemoveTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/RemoveTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/remove'
*/
removeWaitForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: removeWait.url(args, options),
    method: 'post',
})

removeWait.form = removeWaitForm

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
export const skipWait = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skipWait.url(args, options),
    method: 'post',
})

skipWait.definition = {
    methods: ["post"],
    url: '/tasks/{task}/waits/skip',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
skipWait.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return skipWait.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
skipWait.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: skipWait.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
const skipWaitForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skipWait.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\SkipTaskDependencyPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/SkipTaskDependencyPageController.php:17
* @route '/tasks/{task}/waits/skip'
*/
skipWaitForm.post = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: skipWait.url(args, options),
    method: 'post',
})

skipWait.form = skipWaitForm

const tasks = {
    list: Object.assign(list, list),
    task: Object.assign(task, task),
    logs: Object.assign(logs, logs),
    proofs: Object.assign(proofs, proofs),
    comments: Object.assign(comments, comments),
    brief: Object.assign(brief, brief),
    taskExcerpt: Object.assign(taskExcerpt, taskExcerpt),
    taskEntry: Object.assign(taskEntry, taskEntry),
    createTask: Object.assign(createTask, createTask),
    start: Object.assign(start, start),
    block: Object.assign(block, block),
    cancel: Object.assign(cancel, cancel),
    finish: Object.assign(finish, finish),
    addWait: Object.assign(addWait, addWait),
    removeWait: Object.assign(removeWait, removeWait),
    skipWait: Object.assign(skipWait, skipWait),
}

export default tasks