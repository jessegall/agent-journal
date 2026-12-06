import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:23
* @route '/plans/create'
*/
const CreatePlanPageController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreatePlanPageController.url(options),
    method: 'post',
})

CreatePlanPageController.definition = {
    methods: ["post"],
    url: '/plans/create',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:23
* @route '/plans/create'
*/
CreatePlanPageController.url = (options?: RouteQueryOptions) => {
    return CreatePlanPageController.definition.url + queryParams(options)
}

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:23
* @route '/plans/create'
*/
CreatePlanPageController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreatePlanPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:23
* @route '/plans/create'
*/
const CreatePlanPageControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreatePlanPageController.url(options),
    method: 'post',
})

/**
* @see \Domain\Plans\Http\Controllers\CreatePlanPageController::__invoke
* @see domain/Plans/src/Http/Controllers/CreatePlanPageController.php:23
* @route '/plans/create'
*/
CreatePlanPageControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreatePlanPageController.url(options),
    method: 'post',
})

CreatePlanPageController.form = CreatePlanPageControllerForm

export default CreatePlanPageController