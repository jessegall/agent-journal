import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
const ChooseSetupRepositoryController = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSetupRepositoryController.url(args, options),
    method: 'post',
})

ChooseSetupRepositoryController.definition = {
    methods: ["post"],
    url: '/setups/{run}/repository',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
ChooseSetupRepositoryController.url = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions) => {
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

    return ChooseSetupRepositoryController.definition.url
            .replace('{run}', parsedArgs.run.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
ChooseSetupRepositoryController.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: ChooseSetupRepositoryController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
const ChooseSetupRepositoryControllerForm = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseSetupRepositoryController.url(args, options),
    method: 'post',
})

/**
* @see \App\Http\Controllers\Setups\ChooseSetupRepositoryController::__invoke
* @see app/Http/Controllers/Setups/ChooseSetupRepositoryController.php:20
* @route '/setups/{run}/repository'
*/
ChooseSetupRepositoryControllerForm.post = (args: { run: string | number } | [run: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
    action: ChooseSetupRepositoryController.url(args, options),
    method: 'post',
})

ChooseSetupRepositoryController.form = ChooseSetupRepositoryControllerForm

export default ChooseSetupRepositoryController