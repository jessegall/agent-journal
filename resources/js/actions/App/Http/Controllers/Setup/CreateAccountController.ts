import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see app/Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
const CreateAccountController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateAccountController.url(options),
    method: 'post',
})

CreateAccountController.definition = {
    methods: ["post"],
    url: '/setup/accounts',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see app/Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
CreateAccountController.url = (options?: RouteQueryOptions) => {
    return CreateAccountController.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setup\CreateAccountController::__invoke
* @see app/Http/Controllers/Setup/CreateAccountController.php:33
* @route '/setup/accounts'
*/
CreateAccountController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateAccountController.url(options),
    method: 'post',
})

export default CreateAccountController