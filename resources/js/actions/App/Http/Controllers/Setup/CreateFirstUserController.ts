import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
const CreateFirstUserController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateFirstUserController.url(options),
    method: 'post',
})

CreateFirstUserController.definition = {
    methods: ["post"],
    url: '/setup',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
CreateFirstUserController.url = (options?: RouteQueryOptions) => {
    return CreateFirstUserController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
CreateFirstUserController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateFirstUserController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
const CreateFirstUserControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateFirstUserController.url(options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:24
* @route '/setup'
*/
CreateFirstUserControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateFirstUserController.url(options),
    method: 'post',
})

CreateFirstUserController.form = CreateFirstUserControllerForm

export default CreateFirstUserController