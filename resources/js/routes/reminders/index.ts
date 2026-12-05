import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
export const list = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

list.definition = {
    methods: ["get","head"],
    url: '/reminders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
list.url = (options?: RouteQueryOptions) => {
    return list.definition.url + queryParams(options)
}

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
list.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
list.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: list.url(options),
    method: 'head',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
const listForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
listForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: list.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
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

const reminders = {
    list: Object.assign(list, list),
}

export default reminders