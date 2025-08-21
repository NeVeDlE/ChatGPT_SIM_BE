<?php

namespace App\Models\Chat;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;

class Chat extends Model {
    protected $fillable = ['user_id','title','model','system_prompt','archived_at'];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    public function user() { return $this->belongsTo(User::class); }

    public function messages() {
        return $this->hasMany(Message::class);
    }

    public function rootMessages() {
        return $this->messages()->whereNull('parent_id');
    }
}
