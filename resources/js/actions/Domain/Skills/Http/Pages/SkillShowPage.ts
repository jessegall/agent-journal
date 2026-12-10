import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
const SkillShowPage = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillShowPage.url(args, options),
    method: 'get',
})

SkillShowPage.definition = {
    methods: ["get","head"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
SkillShowPage.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return SkillShowPage.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
SkillShowPage.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: SkillShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
SkillShowPage.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: SkillShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
const SkillShowPageForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
SkillShowPageForm.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:38
* @route '/skills/{skill}'
*/
SkillShowPageForm.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: SkillShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

SkillShowPage.form = SkillShowPageForm

export default SkillShowPage