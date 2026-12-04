<?php

namespace App\Http\Controllers;

use App\Http\Resources\MovieResource;
use App\Services\ExternalApi\Contracts\MovieApiInterface;
use App\Services\MovieService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{Group, Subgroup, Unauthenticated, UrlParam};

#[Group('Public')]
#[Subgroup('Movies')]
#[Unauthenticated]
class MovieController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly MovieService $service,
        private readonly MovieApiInterface $api,
    ) {}

    /**
     * List latest movies
     *
     * Released movies from the local catalogue, newest first.
     */
    public function index(): JsonResponse
    {
        $movies = $this->service->getLatest();

        return $this->paginated(
            paginator: $movies,
            message: 'Latest movies',
            resourceClass: MovieResource::class);
    }

    /**
     * Get a movie
     *
     * Looks the movie up by its TMDB id in the local catalogue, then falls
     * back to the TMDB API. Returns 404 when neither has it.
     */
    #[UrlParam('id', 'integer', "The movie's TMDB id.", example: 900000001)]
    public function show(int $id): JsonResponse
    {
        try {
            $movie = $this->service->getMovie((string) $id);
            return $this->success(data: $movie, message: 'Movie details');

        } catch (\RuntimeException $e) {
            // Thrown by MovieService when movie is missing from DB and API is unreachable
            return $this->notFound('Movie not found.');
        }
    }

    /**
     * List upcoming movies
     *
     * From the local catalogue, falling back to the TMDB API.
     */
    public function upcoming(): JsonResponse
    {
        $movies = $this->service->getUpcoming();

        return $this->paginated(
            paginator: $movies,
            message: 'Upcoming movies',
            resourceClass: MovieResource::class);
    }

    /**
     * Search movies
     *
     * Matches the query against movie titles and overviews.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:1', 'max:255', 'regex:/^[A-Za-z0-9() ]+$/s'],
        ], [
            'query.required' => 'Please enter a valid search input.',
            'query.regex'    => 'Please enter a valid search input.',
            'query.max'      => 'Search input must be under 255 characters.',
        ]);

        $movies = $this->service->searchMovies($validated['query']);

        return $this->paginated($movies, 'Search results');
    }
}
