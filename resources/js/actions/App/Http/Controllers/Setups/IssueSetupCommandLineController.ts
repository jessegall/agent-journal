import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see app/Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
const IssueSetupCommandLineController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueSetupCommandLineController.url(args, options),
    method: 'post',
})

IssueSetupCommandLineController.definition = {
    methods: ["post"],
    url: '/setups/{run}/command-line',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see app/Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
IssueSetupCommandLineController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { run: args }
    }

    if (Array.isArray(args)) {
        args = {
            run: args[0],
        }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
        run: args.run,
    }

    return IssueSetupCommandLineController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see app/Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
IssueSetupCommandLineController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: IssueSetupCommandLineController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see app/Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
const IssueSetupCommandLineControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueSetupCommandLineController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\IssueSetupCommandLineController::__invoke
* @see app/Http/Controllers/Setups/IssueSetupCommandLineController.php:22
* @route '/setups/{run}/command-line'
*/
IssueSetupCommandLineControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: IssueSetupCommandLineController.url(args, options),
    method: 'post',
})

IssueSetupCommandLineController.form = IssueSetupCommandLineControllerForm

export default IssueSetupCommandLineController