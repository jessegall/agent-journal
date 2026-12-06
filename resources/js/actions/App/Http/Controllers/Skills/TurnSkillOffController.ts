import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
const TurnSkillOffController = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TurnSkillOffController.url(args, options),
    method: 'post',
})

TurnSkillOffController.definition = {
    methods: ["post"],
    url: '/skills/{skill}/off',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
TurnSkillOffController.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return TurnSkillOffController.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
TurnSkillOffController.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TurnSkillOffController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
const TurnSkillOffControllerForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TurnSkillOffController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOffController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOffController.php:19
* @route '/skills/{skill}/off'
*/
TurnSkillOffControllerForm.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TurnSkillOffController.url(args, options),
    method: 'post',
})

TurnSkillOffController.form = TurnSkillOffControllerForm

export default TurnSkillOffController