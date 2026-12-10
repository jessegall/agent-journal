import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
const TaskShowPage = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TaskShowPage.url(args, options),
    method: 'get',
})

TaskShowPage.definition = {
    methods: ["get","head"],
    url: '/tasks/{task}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
TaskShowPage.url = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return TaskShowPage.definition.url
            .replace('{task}', parsedArgs.task.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
TaskShowPage.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TaskShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
TaskShowPage.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TaskShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
const TaskShowPageForm = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TaskShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
TaskShowPageForm.get = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TaskShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Pages\TaskShowPage::__invoke
* @see domain/Tasks/src/Http/Pages/TaskShowPage.php:38
* @route '/tasks/{task}'
*/
TaskShowPageForm.head = (args: { task: string | number } | [task: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TaskShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

TaskShowPage.form = TaskShowPageForm

export default TaskShowPage