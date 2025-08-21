<?php

namespace App\Models\User;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Chat\Chat;
use App\Models\CustomDashboard\Report;
use App\Notifications\User\SendOtpNotification;
use App\Traits\HasSearch;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasMedia
{

    use HasApiTokens, HasFactory, Notifiable, SoftDeletes, InteractsWithMedia, HasRoles, HasSearch, Notifiable;

    //LogsActivity;

    protected $with = ['roles', 'permissions'];
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'gender',
        'birthday',
        'email_verified_at',
        'email_verification_code',
        'password_reset_code',
        'password_reset_code_expires_at',
        'preferred_language',
        'password_setup_token',
        'password_setup_expires_at',
        'email_verification_code_expires_at',
    ];
    public static array $searchable = [
        'name' => 'like',
        'email' => 'like',
        'phone' => 'like',
        'birthday' => '=',
        'roles.name' => 'like'
    ];
    public string $logsName = "users";
    public string $guard_name = 'api';

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function chats()
    {
        return $this->hasMany(Chat::class);

    }


    public function sendEmailVerificationNotification(): void
    {
        $otp = rand(100000, 999999);
        $this->update([
            'email_verification_code' => $otp,
            'email_verification_code_expires_at' => now()->addMinutes(10),
        ]);
        $this->notify(new SendOtpNotification($otp, 'Email Verification OTP'));
    }


    public function markEmailAsVerified(): bool
    {
        return $this->forceFill([
            'email_verified_at' => $this->freshTimestamp(),
        ])->save();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->singleFile();
    }

    protected function fullname(): Attribute
    {
        return Attribute::get(fn() => trim("{$this->first_name} {$this->last_name}"));
    }


}
