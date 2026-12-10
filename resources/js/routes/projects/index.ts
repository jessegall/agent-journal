import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
*/
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/projects',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
*/
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
*/
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
*/
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
*/
const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
*/
indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: index.url(options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectsIndexPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectsIndexPage.php:30
* @route '/projects'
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
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
export const show = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
show.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { project: args }
    }

    if (Array.isArray(args)) {
        args = {
            project: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        project: args.project,
    }

    return show.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
show.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
show.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
const showForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
showForm.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:30
* @route '/projects/{project}'
*/
showForm.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: show.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

show.form = showForm

const projects = {
    index: Object.assign(index, index),
    show: Object.assign(show, show),
}

export default projects