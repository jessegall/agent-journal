import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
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
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
* @route '/skills'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
* @route '/skills'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
* @route '/skills'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
* @route '/skills'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
* @route '/skills'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillsIndexPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillsIndexPage.php:30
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
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
export const show = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/skills/{skill}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
show.url = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return show.definition.url
            .replace('{skill}', parsedArgs.skill.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
show.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
show.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
const showForm = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
showForm.get = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Skills\Http\Pages\SkillShowPage::__invoke
* @see domain/Skills/src/Http/Pages/SkillShowPage.php:30
* @route '/skills/{skill}'
*/
showForm.head = (args: { skill: string | number } | [skill: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const skills = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default skills