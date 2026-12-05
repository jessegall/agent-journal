import SearchHitsController from './SearchHitsController'
import SearchSourcesController from './SearchSourcesController'

const Search = {
    SearchHitsController: Object.assign(SearchHitsController, SearchHitsController),
    SearchSourcesController: Object.assign(SearchSourcesController, SearchSourcesController),
}

export default Search