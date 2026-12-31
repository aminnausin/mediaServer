<?php

namespace App\Pulse;

use Illuminate\Support\Collection;
use Laravel\Pulse\Users;

class EagerUsers extends Users {
    public function load(Collection $keys): self {
        parent::load($keys);

        $this->resolvedUsers->load('profile.primaryAvatar');

        return $this;
    }
}
