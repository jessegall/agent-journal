import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskController.php:28
* @route '/tasks'
*/
const CreateTaskController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateTaskController.url(options),
    method: 'post',
})

CreateTaskController.definition = {
    methods: ["post"],
    url: '/tasks',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskController.php:28
* @route '/tasks'
*/
CreateTaskController.url = (options?: RouteQueryOptions) => {
    return CreateTaskController.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskController.php:28
* @route '/tasks'
*/
CreateTaskController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateTaskController.url(options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskController.php:28
* @route '/tasks'
*/
const CreateTaskControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateTaskController.url(options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskController.php:28
* @route '/tasks'
*/
CreateTaskControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateTaskController.url(options),
    method: 'post',
})

CreateTaskController.form = CreateTaskControllerForm

export default CreateTaskController