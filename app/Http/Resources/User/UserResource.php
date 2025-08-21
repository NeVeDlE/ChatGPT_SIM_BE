<?php

namespace App\Http\Resources\User;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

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
            'phone' => $this->phone,
            'avatar' => $this->getFirstMediaUrl('avatar'),
            'email' => $this->email,
            'birthday' => $this->birthday ? Carbon::parse($this->birthday)->format("Y-m-d") : null,
            'gender' => $this->gender,
            'role' => $this->roles->isNotEmpty() ? new RoleResource($this->roles->first()) : null,
            // 'permissions' => $this->getPermissions(),
            'preferred_language'=>$this->preferred_language,
            'email_verified' => (boolean)$this->email_verified_at,
            'updated_at' => (string)$this->updated_at,
            'created_at' => (string)$this->created_at,
            'search_history' => $this->search_history,
        ];
    }


    protected function getPermissions()
    {
        return $this->roles->pluck('permissions')->flatten()->map(function ($item) {
            return $item['name'];
        }
        );
    }
}
