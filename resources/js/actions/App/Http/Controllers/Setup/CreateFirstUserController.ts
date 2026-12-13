import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:32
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
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:32
* @route '/setup'
*/
CreateFirstUserController.url = (options?: RouteQueryOptions) => {
    return CreateFirstUserController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateFirstUserController::__invoke
* @see app/Http/Controllers/Setup/CreateFirstUserController.php:32
* @route '/setup'
*/
CreateFirstUserController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateFirstUserController.url(options),
    method: 'post',
})

export default CreateFirstUserController