import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
const TasksIndexPage = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TasksIndexPage.url(options),
    method: 'get',
})

TasksIndexPage.definition = {
    methods: ["get","head"],
    url: '/tasks',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
TasksIndexPage.url = (options?: RouteQueryOptions) => {
    return TasksIndexPage.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
TasksIndexPage.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: TasksIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
TasksIndexPage.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: TasksIndexPage.url(options),
    method: 'head',
})

/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
const TasksIndexPageForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TasksIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
TasksIndexPageForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TasksIndexPage.url(options),
    method: 'get',
})

/**
* @see \Domain\Tasks\Http\Pages\TasksIndexPage::__invoke
* @see domain/Tasks/src/Http/Pages/TasksIndexPage.php:30
* @route '/tasks'
*/
TasksIndexPageForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: TasksIndexPage.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

TasksIndexPage.form = TasksIndexPageForm

export default TasksIndexPage