import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/skills',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::index
* @see app/Http/Controllers/Skills/SkillsController.php:17
* @route '/skills'
*/
indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url({
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

index.form = indexForm

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
export const skill = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: skill.url(args, options),
    method: 'get',
})

skill.definition = {
    methods: ["get","head"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skill.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return skill.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skill.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: skill.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skill.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: skill.url(args, options),
    method: 'head',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
const skillForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skill.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skillForm.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skill.url(args, options),
    method: 'get',
})

/**
* @see \App\Http\Controllers\Skills\SkillsController::skill
* @see app/Http/Controllers/Skills/SkillsController.php:22
* @route '/skills/{skill}'
*/
skillForm.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: skill.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

skill.form = skillForm

const SkillsController = { index, skill }

export default SkillsController