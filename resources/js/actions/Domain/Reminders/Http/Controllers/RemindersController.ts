import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
const RemindersController = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RemindersController.url(options),
    method: 'get',
})

RemindersController.definition = {
    methods: ["get","head"],
    url: '/reminders',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
RemindersController.url = (options?: RouteQueryOptions) => {
    return RemindersController.definition.url + queryParams(options)
}

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
RemindersController.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: RemindersController.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
RemindersController.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: RemindersController.url(options),
    method: 'head',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
const RemindersControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RemindersController.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
RemindersControllerForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RemindersController.url(options),
    method: 'get',
})

/**
* @see \Domain\Reminders\Http\Controllers\RemindersController::__invoke
* @see domain/Reminders/src/Http/Controllers/RemindersController.php:14
* @route '/reminders'
*/
RemindersControllerForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: RemindersController.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

RemindersController.form = RemindersControllerForm

export default RemindersController