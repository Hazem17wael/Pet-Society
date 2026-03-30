<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification as FirebaseNotification;

class MatchNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $user;

    public function __construct($user)
    {
        $this->user = $user;
    }

    public function via($notifiable)
    {
        return ['fcm']; // Use 'fcm' to send notifications via Firebase Cloud Messaging (FCM)
    }

    public function toFCM($notifiable)
    {
        // Assuming $notifiable has a 'fcm_token' attribute
        $deviceToken = $notifiable->fcm_token;

        return CloudMessage::withTarget('token', $deviceToken)
            ->withNotification(FirebaseNotification::create('You have a new match!', 'Click to view your match.'))
            ->withData([
                'type' => 'match',
                'user_id' => $this->user->id,
                // Add any additional data you want to send with the notification
            ]);
    }
}
