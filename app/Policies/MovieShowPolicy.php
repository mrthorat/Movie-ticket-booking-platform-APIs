<?php

namespace App\Policies;

use App\Models\MovieShow;
use App\Models\Theater;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class MovieShowPolicy extends OwnerPolicy
{
    /**
     * Admin bypasses all methods below
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        return null;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user, Theater $theater): bool
    {
        return $this->ownsCurrentTheater($user, $theater);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, MovieShow $movieShow): bool
    {
        return $this->ownsCurrentTheater($user, $movieShow->screen->theater);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Theater $theater): bool
    {
        return $this->ownsCurrentTheater($user, $theater);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, MovieShow $movieShow): bool
    {
        return $this->ownsCurrentTheater($user, $movieShow->screen->theater);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, MovieShow $movieShow): bool
    {
        return $this->ownsCurrentTheater($user, $movieShow->screen->theater);
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, MovieShow $movieShow): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, MovieShow $movieShow): bool
    {
        return false;
    }
}
