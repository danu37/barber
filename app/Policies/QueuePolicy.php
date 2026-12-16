<?php

namespace App\Policies;

use App\Models\Queue;
use App\Models\User;

class QueuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->exists;
    }

    public function view(User $user, Queue $queue): bool
    {
        return $user->exists;
    }

    public function updateStatus(User $user, Queue $queue): bool
    {
        return $user->exists && $queue->isActive();
    }
}
