<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, InteractsWithMedia, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'avatar',
        'password',
    ];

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

    public function getRoleAttribute(): ?string
    {
        return $this->roles->first()?->name;
    }

    public function roleRank(): int
    {
        return match ($this->role) {
            'dev' => 3,
            'admin' => 2,
            'editor' => 1,
            default => 0,
        };
    }

    public function canBeManagedBy(User $actor): bool
    {
        return $actor->id === $this->id
            || $actor->hasRole('dev')
            || $this->roleRank() < $actor->roleRank();
    }

    public function releaseAvatarMedia(): void
    {
        // keep the file in the shared library; only the avatar link is cleared
        $this->media()
            ->where('collection_name', 'User/avatar')
            ->get()
            ->each(function ($media) {
                $media->collection_name = 'Media/image';
                $media->save();
            });

        $this->unsetRelation('media');
    }

    public function sermons()
    {
        return $this->hasMany(Sermon::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class);
    }
}
