<?php

namespace App\Services\User;

use App\Models\User\User;
use App\Notifications\User\PasswordSetupNotification;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserService
{
    public function getPaginatedOrAllUsers($request)
    {
        if ($request->has('per_page')) {
            return User::query()
                ->applySearch($request->search, $request->searchJoin)
                ->latest()
                ->paginate($request->per_page ?? 10);
        }

        return User::query()
            ->applySearch($request->search, $request->searchJoin)->latest()->get();
    }

    public function show($userId)
    {
        try {
            return User::findOrFail($userId);
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    public function create(array $data): User
    {
        DB::beginTransaction();
        try {
            $user = User::create($data);
            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
            } else {
                $user->syncRoles(['user']);
            }
            if (isset($data['avatar'])) {
                attachMedia($user, $data['avatar'], 'avatar');
            }
            DB::commit();

            return $user;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function update($userId, array $data)
    {
        DB::beginTransaction();

        try {
            // Remove 'avatar' from data to prevent updating non-existent column
            $userData = collect($data)->except('avatar')->toArray();
            /*
                        if (isset($data['password'])) {
                            $userData['password'] = Hash::make($data['password']);
                        }*/

            $user = User::findOrFail($userId);

            $user->update($userData);

            if (isset($data['role'])) {
                $user->syncRoles([$data['role']]);
            }

            // uncomment if u need email verification
            /*
            if ($user->wasChanged('email')) {
                $user->markEmailAsUnverified();
                $user->sendEmailVerificationNotification();
            }
            */


            // Attach new avatar if provided
            if (isset($data['avatar'])) {
                attachMedia($user, $data['avatar'], 'avatar');
            }

            DB::commit();
            return $user;

        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    /**
     * @throws Exception
     */
    public function delete($userId)
    {
        DB::beginTransaction();
        try {
            $user = User::withTrashed()->findOrFail($userId);
            $user->forceDelete();
            DB::commit();
            return $user;

        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception($e->getMessage());
        }
    }

    public function sendPasswordSetupLink(User $user): void
    {
        $raw = Str::random(60);

        $user->update([
            'password_setup_token' => hash('sha256', $raw),
            'password_setup_expires_at' => Carbon::now()->addHours(24),
        ]);

        $link = config('app.front_url') . "/password-creation/{$raw}";
        $user->notify(new PasswordSetupNotification($link));
    }

    public function completePasswordSetup(string $rawToken, string $newPassword): User
    {
        $hashed = hash('sha256', $rawToken);

        $user = User::where('password_setup_token', $hashed)
            ->where('password_setup_expires_at', '>', now())
            ->firstOrFail();

        $user->update([
            'password' => Hash::make($newPassword),
            'password_setup_token' => null,
            'password_setup_expires_at' => null,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        return $user;
    }


    public function getUserByEmail(string $email): User
    {
        return User::query()->where('email', $email)->first();
    }
}
