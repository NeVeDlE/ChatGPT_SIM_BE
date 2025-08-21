<?php

namespace App\Models\Chat;

use App\Models\User\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model {
    use SoftDeletes;

    protected $fillable = [
        'chat_id','user_id','role','content','status',
        'parent_id','root_id','depth','tokens_input','tokens_output','latency_ms','metadata'
    ];

    protected $casts = [
        'content'  => 'array',
        'metadata' => 'array',
    ];

    public function chat()    { return $this->belongsTo(Chat::class); }
    public function user()    { return $this->belongsTo(User::class); }
    public function parent()  { return $this->belongsTo(Message::class, 'parent_id'); }
    public function children(){ return $this->hasMany(Message::class, 'parent_id'); }

    // Scopes
    public function scopeLeaves($q) { return $q->doesntHave('children'); }
}
