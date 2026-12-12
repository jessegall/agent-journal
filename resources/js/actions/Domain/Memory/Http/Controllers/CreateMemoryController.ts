import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Memory\Http\Controllers\CreateMemoryController::__invoke
* @see domain/Memory/src/Http/Controllers/CreateMemoryController.php:28
* @route '/memories'
*/
const CreateMemoryController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateMemoryController.url(options),
    method: 'post',
})

CreateMemoryController.definition = {
    methods: ["post"],
    url: '/memories',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Memory\Http\Controllers\CreateMemoryController::__invoke
* @see domain/Memory/src/Http/Controllers/CreateMemoryController.php:28
* @route '/memories'
*/
CreateMemoryController.url = (options?: RouteQueryOptions) => {
    return CreateMemoryController.definition.url + queryParams(options)
}

/**
* @see \Domain\Memory\Http\Controllers\CreateMemoryController::__invoke
* @see domain/Memory/src/Http/Controllers/CreateMemoryController.php:28
* @route '/memories'
*/
CreateMemoryController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateMemoryController.url(options),
    method: 'post',
})

/**
* @see \Domain\Memory\Http\Controllers\CreateMemoryController::__invoke
* @see domain/Memory/src/Http/Controllers/CreateMemoryController.php:28
* @route '/memories'
*/
const CreateMemoryControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateMemoryController.url(options),
    method: 'post',
})

/**
* @see \Domain\Memory\Http\Controllers\CreateMemoryController::__invoke
* @see domain/Memory/src/Http/Controllers/CreateMemoryController.php:28
* @route '/memories'
*/
CreateMemoryControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateMemoryController.url(options),
    method: 'post',
})

CreateMemoryController.form = CreateMemoryControllerForm

export default CreateMemoryController