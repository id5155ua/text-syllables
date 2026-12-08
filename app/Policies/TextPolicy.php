<?php

namespace App\Policies;

use App\Models\Text;
use App\Models\User;

class TextPolicy
{
    /**
     * Determine whether the user can view any texts.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the text.
     */
    public function view(User $user, Text $text): bool
    {
        return $user->id === $text->user_id;
    }

    /**
     * Determine whether the user can create texts.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the text.
     */
    public function update(User $user, Text $text): bool
    {
        return $user->id === $text->user_id;
    }

    /**
     * Determine whether the user can delete the text.
     */
    public function delete(User $user, Text $text): bool
    {
        return $user->id === $text->user_id;
    }
}
