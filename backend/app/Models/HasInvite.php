<?php

namespace App\Models;

// Taklif (invite) havolasi uchun umumiy xususiyatlar
trait HasInvite
{
    public function initializeHasInvite()
    {
        $this->fillable = array_merge($this->fillable, ['email', 'invite_token', 'invite_expires_at']);
        $this->hidden = array_merge($this->hidden, ['invite_token']);
        $this->appends = array_merge($this->appends, ['invite_pending']);
    }

    public function getInvitePendingAttribute()
    {
        return !empty($this->attributes['invite_token'] ?? null);
    }
}
