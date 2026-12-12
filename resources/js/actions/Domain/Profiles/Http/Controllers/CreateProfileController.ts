import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\CreateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/CreateProfileController.php:28
* @route '/profiles'
*/
const CreateProfileController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProfileController.url(options),
    method: 'post',
})

CreateProfileController.definition = {
    methods: ["post"],
    url: '/profiles',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\CreateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/CreateProfileController.php:28
* @route '/profiles'
*/
CreateProfileController.url = (options?: RouteQueryOptions) => {
    return CreateProfileController.definition.url + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\CreateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/CreateProfileController.php:28
* @route '/profiles'
*/
CreateProfileController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateProfileController.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\CreateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/CreateProfileController.php:28
* @route '/profiles'
*/
const CreateProfileControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateProfileController.url(options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\CreateProfileController::__invoke
* @see domain/Profiles/src/Http/Controllers/CreateProfileController.php:28
* @route '/profiles'
*/
CreateProfileControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateProfileController.url(options),
    method: 'post',
})

CreateProfileController.form = CreateProfileControllerForm

export default CreateProfileController