import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \Domain\Skills\Http\Controllers\CreateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/CreateSkillController.php:28
* @route '/skills'
*/
const CreateSkillController = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateSkillController.url(options),
    method: 'post',
})

CreateSkillController.definition = {
    methods: ["post"],
    url: '/skills',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Skills\Http\Controllers\CreateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/CreateSkillController.php:28
* @route '/skills'
*/
CreateSkillController.url = (options?: RouteQueryOptions) => {
    return CreateSkillController.definition.url + queryParams(options)
}

/**
* @see \Domain\Skills\Http\Controllers\CreateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/CreateSkillController.php:28
* @route '/skills'
*/
CreateSkillController.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: CreateSkillController.url(options),
    method: 'post',
})

/**
* @see \Domain\Skills\Http\Controllers\CreateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/CreateSkillController.php:28
* @route '/skills'
*/
const CreateSkillControllerForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateSkillController.url(options),
    method: 'post',
})

/**
* @see \Domain\Skills\Http\Controllers\CreateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/CreateSkillController.php:28
* @route '/skills'
*/
CreateSkillControllerForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: CreateSkillController.url(options),
    method: 'post',
})

CreateSkillController.form = CreateSkillControllerForm

export default CreateSkillController