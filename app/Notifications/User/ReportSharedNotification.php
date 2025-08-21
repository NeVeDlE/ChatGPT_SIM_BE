<?php

namespace App\Notifications\User;

use App\Models\CustomDashboard\Report;
use App\Models\User\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Lang;

class ReportSharedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected Report $report;
    protected string $permission;
    protected User $sharer;

    public function __construct(Report $report, string $permission, User $sharer)
    {
        $this->report = $report;
        $this->permission = $permission;
        $this->sharer = $sharer;
    }

    /** Deliver via database and mail */
    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    /** Payload saved in `notifications.data` */
    public function toDatabase($notifiable): array
    {
        $permissionLabels = [];
        foreach (['en', 'ar'] as $locale) {
            App::setLocale($locale);
            $permissionLabels[$locale] = Lang::get("notifications.permissions.{$this->permission}");
        }

        $messages = [];
        foreach (['en', 'ar'] as $locale) {
            App::setLocale($locale);

            $sharedLine     = trans('notifications.report_shared', [
                'sharer' => $this->sharer->name,
                'report' => $this->report->title,
            ]);
            $permissionLine = trans('notifications.permission_granted', [
                'permission' => $permissionLabels[$locale],
            ]);

            $messages[$locale] = trim("$sharedLine $permissionLine");
        }

        return [
            'report_id'      => $this->report->id,
            'url'            => config('app.front_url') . '/dashboard/builder/report/' . $this->report->id,
            'message'        => $messages,
        ];
    }

    /** Optional email notification */
    public function toMail($notifiable): MailMessage
    {
        $lang = $notifiable->preferred_language;

        App::setLocale($lang);

        $permissionLabel = Lang::get("notifications.permissions.{$this->permission}");

        return (new MailMessage)
            ->subject(trans('notifications.mail.subject'))
            ->greeting(trans('notifications.mail.greeting', [
                'name' => $notifiable->name,
            ]))
            ->line(trans('notifications.mail.line1', [
                'sharer' => $this->sharer->name,
                'report' => $this->report->title,
            ]))

            ->line(trans('notifications.mail.line2', [
                'permission' => $permissionLabel,
            ]))
            ->action(
                trans('notifications.mail.action'),
                config('app.front_url') . "/dashboard/builder/report/{$this->report->id}"
            )
            ->line(trans('notifications.mail.thanks'));
    }
}
