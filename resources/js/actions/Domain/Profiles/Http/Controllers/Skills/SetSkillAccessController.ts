import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
const SetSkillAccessController = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SetSkillAccessController.url(args, options),
    method: 'post',
})

SetSkillAccessController.definition = {
    methods: ["post"],
    url: '/skills/{skill}/profiles/{profile}',
} satisfies RouteDefinition<["post"]>

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
SetSkillAccessController.url = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
            skill: args[0],
            profile: args[1],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        skill: args.skill,
        profile: args.profile,
    }

    return SetSkillAccessController.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace('{profile}', parsedArgs.profile.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
SetSkillAccessController.post = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: SetSkillAccessController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
const SetSkillAccessControllerForm = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SetSkillAccessController.url(args, options),
    method: 'post',
})

/**
* @see \Domain\Profiles\Http\Controllers\Skills\SetSkillAccessController::__invoke
* @see domain/Profiles/src/Http/Controllers/Skills/SetSkillAccessController.php:21
* @route '/skills/{skill}/profiles/{profile}'
*/
SetSkillAccessControllerForm.post = (args: { skill: string | number, profile: string | number } | [skill: string | number, profile: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: SetSkillAccessController.url(args, options),
    method: 'post',
})

SetSkillAccessController.form = SetSkillAccessControllerForm

export default SetSkillAccessController