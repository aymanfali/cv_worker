<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ProfileService
{
    public function update(User $user, array $data): User
    {
        $oldAvatar = $user->avatar;
        if (($data['remove_avatar'] ?? false) === true) {
            $data['avatar'] = null;
        }
        if (($data['avatar'] ?? null) instanceof UploadedFile) {
            $data['avatar'] = $data['avatar']->store('avatars', 'public');
        }
        unset($data['remove_avatar']);
        $user->fill($data)->save();
        if ($oldAvatar && $oldAvatar !== $user->avatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $user->refresh();
    }
}
