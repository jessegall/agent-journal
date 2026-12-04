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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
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
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
task.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
task.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: task.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
const taskForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
* @route '/tasks/{task}'
*/
taskForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: task.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Controllers\TasksController::task
* @see domain/Tasks/src/Http/Controllers/TasksController.php:22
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

const TasksController = { index, task }

export default TasksController