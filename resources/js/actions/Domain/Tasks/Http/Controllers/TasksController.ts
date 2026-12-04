import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
* @route '/tasks'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
* @route '/tasks'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
* @route '/tasks'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
* @route '/tasks'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
* @route '/tasks'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::index
* @see domain/Tasks/src/Http/Controllers/TasksController.php:17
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
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
const taska9210b42b2fb5ac9933186a51e3242ee = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: taska9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

taska9210b42b2fb5ac9933186a51e3242ee.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
taska9210b42b2fb5ac9933186a51e3242ee.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return taska9210b42b2fb5ac9933186a51e3242ee.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
taska9210b42b2fb5ac9933186a51e3242ee.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: taska9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
taska9210b42b2fb5ac9933186a51e3242ee.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: taska9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
const taska9210b42b2fb5ac9933186a51e3242eeForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taska9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
taska9210b42b2fb5ac9933186a51e3242eeForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taska9210b42b2fb5ac9933186a51e3242ee.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
taska9210b42b2fb5ac9933186a51e3242eeForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: taska9210b42b2fb5ac9933186a51e3242ee.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

taska9210b42b2fb5ac9933186a51e3242ee.form = taska9210b42b2fb5ac9933186a51e3242eeForm
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
const task69eedbcc8afe1b5faa92c147a3f941c0 = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task69eedbcc8afe1b5faa92c147a3f941c0.url(args, options),
    method: 'get',
})

task69eedbcc8afe1b5faa92c147a3f941c0.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/{tab}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
task69eedbcc8afe1b5faa92c147a3f941c0.url = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            task: args[0],
            tab: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        task: args.task,
        tab: args.tab,
    }

    return task69eedbcc8afe1b5faa92c147a3f941c0.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{tab}', parsedArgs.tab.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
task69eedbcc8afe1b5faa92c147a3f941c0.get = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task69eedbcc8afe1b5faa92c147a3f941c0.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
task69eedbcc8afe1b5faa92c147a3f941c0.head = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: task69eedbcc8afe1b5faa92c147a3f941c0.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
const task69eedbcc8afe1b5faa92c147a3f941c0Form = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task69eedbcc8afe1b5faa92c147a3f941c0.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
task69eedbcc8afe1b5faa92c147a3f941c0Form.get = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task69eedbcc8afe1b5faa92c147a3f941c0.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/{tab}'
*/
task69eedbcc8afe1b5faa92c147a3f941c0Form.head = (args: { task: string | number, tab: string | number } | [task: string | number, tab: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task69eedbcc8afe1b5faa92c147a3f941c0.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

task69eedbcc8afe1b5faa92c147a3f941c0.form = task69eedbcc8afe1b5faa92c147a3f941c0Form
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
const task085023fbe97ecbba6832ed2c2eba5aed = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task085023fbe97ecbba6832ed2c2eba5aed.url(args, options),
    method: 'get',
})

task085023fbe97ecbba6832ed2c2eba5aed.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/brief/{excerpt}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
task085023fbe97ecbba6832ed2c2eba5aed.url = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions) => {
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

    return task085023fbe97ecbba6832ed2c2eba5aed.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{excerpt}', parsedArgs.excerpt.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
task085023fbe97ecbba6832ed2c2eba5aed.get = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task085023fbe97ecbba6832ed2c2eba5aed.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
task085023fbe97ecbba6832ed2c2eba5aed.head = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: task085023fbe97ecbba6832ed2c2eba5aed.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
const task085023fbe97ecbba6832ed2c2eba5aedForm = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task085023fbe97ecbba6832ed2c2eba5aed.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
task085023fbe97ecbba6832ed2c2eba5aedForm.get = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task085023fbe97ecbba6832ed2c2eba5aed.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/brief/{excerpt}'
*/
task085023fbe97ecbba6832ed2c2eba5aedForm.head = (args: { task: string | number, excerpt: string | number } | [task: string | number, excerpt: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task085023fbe97ecbba6832ed2c2eba5aed.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

task085023fbe97ecbba6832ed2c2eba5aed.form = task085023fbe97ecbba6832ed2c2eba5aedForm
/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
const task9e4a5d70bdb4c3726ee515276c6b409f = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

task9e4a5d70bdb4c3726ee515276c6b409f.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}/logs/{entry}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
task9e4a5d70bdb4c3726ee515276c6b409f.url = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions) => {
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

    return task9e4a5d70bdb4c3726ee515276c6b409f.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace('{entry}', parsedArgs.entry.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
task9e4a5d70bdb4c3726ee515276c6b409f.get = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
task9e4a5d70bdb4c3726ee515276c6b409f.head = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: task9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
const task9e4a5d70bdb4c3726ee515276c6b409fForm = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
task9e4a5d70bdb4c3726ee515276c6b409fForm.get = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task9e4a5d70bdb4c3726ee515276c6b409f.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}/logs/{entry}'
*/
task9e4a5d70bdb4c3726ee515276c6b409fForm.head = (args: { task: string | number, entry: string | number } | [task: string | number, entry: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task9e4a5d70bdb4c3726ee515276c6b409f.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

task9e4a5d70bdb4c3726ee515276c6b409f.form = task9e4a5d70bdb4c3726ee515276c6b409fForm

/**
* Multiple routes resolve to \Domain\Tasks\Http\Controllers\TasksController::task, so this export is a
* dictionary keyed by URI rather than a callable, with the verbs prefixed where two routes share a URI.
* Call a specific route with `task['<key>'](...)`, or import the route by name from your
* generated `routes/` directory.
*/
export const task = {
    '/tasks/{task}': taska9210b42b2fb5ac9933186a51e3242ee,
    '/tasks/{task}/{tab}': task69eedbcc8afe1b5faa92c147a3f941c0,
    '/tasks/{task}/brief/{excerpt}': task085023fbe97ecbba6832ed2c2eba5aed,
    '/tasks/{task}/logs/{entry}': task9e4a5d70bdb4c3726ee515276c6b409f,
}

const TasksController = { index, task }

export default TasksController