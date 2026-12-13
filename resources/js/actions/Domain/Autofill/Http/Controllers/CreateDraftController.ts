import { queryParams, type RouteQueryOptions, type RouteDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:40
* @route '/drafts'
*/
const CreateDraftController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDraftController.url(options),
    method: 'post',
})

CreateDraftController.definition = {
    methods: ["post"],
    url: '/drafts',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:40
* @route '/drafts'
*/
CreateDraftController.url = (options?: RouteQueryOptions) => {
    return CreateDraftController.definition.url + queryParams(options)
}

/**
* @see \Domain\Autofill\Http\Controllers\CreateDraftController::__invoke
* @see domain/Autofill/src/Http/Controllers/CreateDraftController.php:40
* @route '/drafts'
*/
CreateDraftController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateDraftController.url(options),
    method: 'post',
})

export default CreateDraftController