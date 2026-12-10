import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
const ProjectShowPage = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProjectShowPage.url(args, options),
    method: 'get',
})

ProjectShowPage.definition = {
    methods: ["get","head"],
    url: '/projects/{project}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
ProjectShowPage.url = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ProjectShowPage.definition.url
            .replace('{project}', parsedArgs.project.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
ProjectShowPage.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: ProjectShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
ProjectShowPage.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: ProjectShowPage.url(args, options),
    method: 'head',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
const ProjectShowPageForm = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProjectShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
ProjectShowPageForm.get = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProjectShowPage.url(args, options),
    method: 'get',
})

/**
* @see \Domain\Projects\Http\Pages\ProjectShowPage::__invoke
* @see domain/Projects/src/Http/Pages/ProjectShowPage.php:38
* @route '/projects/{project}'
*/
ProjectShowPageForm.head = (args: { project: string | number } | [project: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
    action: ProjectShowPage.url(args, {
        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
            _method: 'HEAD',
            ...(options?.query ?? options?.mergeQuery ?? {}),
        }
    }),
    method: 'get',
})

ProjectShowPage.form = ProjectShowPageForm

export default ProjectShowPage