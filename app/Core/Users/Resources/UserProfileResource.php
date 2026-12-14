<?php

namespace App\Core\Users\Resources;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Extends the standard user representation with data
 * provided by registered profile contributors.
 */
class UserProfileResource extends UserResource
{
    public function __construct(
        User $user,
        private readonly array $modules
    ) {
        parent::__construct($user);
    }

    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'modules' => (object) $this->modules,
        ];
    }
}
