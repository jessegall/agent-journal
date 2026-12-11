import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Skills\Http\Controllers\UpdateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/UpdateSkillController.php:27
* @route '/skills/{skill}'
*/
const UpdateSkillController = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateSkillController.url(args, options),
    method: 'post',
})

UpdateSkillController.definition = {
    methods: ["post"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Skills\Http\Controllers\UpdateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/UpdateSkillController.php:27
* @route '/skills/{skill}'
*/
UpdateSkillController.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { skill: args }
    }

    if (Array.isArray(args)) {
        args = {
            skill: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        skill: args.skill,
    }

    return UpdateSkillController.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Skills\Http\Controllers\UpdateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/UpdateSkillController.php:27
* @route '/skills/{skill}'
*/
UpdateSkillController.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: UpdateSkillController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Skills\Http\Controllers\UpdateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/UpdateSkillController.php:27
* @route '/skills/{skill}'
*/
const UpdateSkillControllerForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateSkillController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Skills\Http\Controllers\UpdateSkillController::__invoke
* @see domain/Skills/src/Http/Controllers/UpdateSkillController.php:27
* @route '/skills/{skill}'
*/
UpdateSkillControllerForm.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: UpdateSkillController.url(args, options),
    method: 'post',
})

UpdateSkillController.form = UpdateSkillControllerForm

export default UpdateSkillController