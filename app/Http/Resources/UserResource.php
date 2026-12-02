<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'weight' => $this->weight !== null ? (float) $this->weight : null,
            'height' => $this->height !== null ? (float) $this->height : null,
            'allergies' => $this->allergies,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
