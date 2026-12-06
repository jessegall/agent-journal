import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:27
* @route '/tasks/create'
*/
const CreateTaskPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateTaskPageController.url(options),
    method: 'post',
})

CreateTaskPageController.definition = {
    methods: ["post"],
    url: '/tasks/create',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:27
* @route '/tasks/create'
*/
CreateTaskPageController.url = (options?: RouteQueryOptions) => {
    return CreateTaskPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:27
* @route '/tasks/create'
*/
CreateTaskPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateTaskPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:27
* @route '/tasks/create'
*/
const CreateTaskPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateTaskPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Tasks\Http\Controllers\CreateTaskPageController::__invoke
* @see domain/Tasks/src/Http/Controllers/CreateTaskPageController.php:27
* @route '/tasks/create'
*/
CreateTaskPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateTaskPageController.url(options),
    method: 'post',
})

CreateTaskPageController.form = CreateTaskPageControllerForm

export default CreateTaskPageController