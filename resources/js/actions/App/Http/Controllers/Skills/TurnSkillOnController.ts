import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
const TurnSkillOnController = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TurnSkillOnController.url(args, options),
    method: 'post',
})

TurnSkillOnController.definition = {
    methods: ["post"],
    url: '/skills/{skill}/on',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
TurnSkillOnController.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return TurnSkillOnController.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
TurnSkillOnController.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: TurnSkillOnController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
const TurnSkillOnControllerForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TurnSkillOnController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Skills\TurnSkillOnController::__invoke
* @see app/Http/Controllers/Skills/TurnSkillOnController.php:19
* @route '/skills/{skill}/on'
*/
TurnSkillOnControllerForm.post = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: TurnSkillOnController.url(args, options),
    method: 'post',
})

TurnSkillOnController.form = TurnSkillOnControllerForm

export default TurnSkillOnController