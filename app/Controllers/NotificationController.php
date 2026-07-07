<?php

declare(strict_types=1);

class NotificationController
{
    private Notification $notifications;

    public function __construct(private mysqli $db)
    {
        $this->notifications = new Notification($db);
    }

    public function index(): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);

        render('notifications/index', [
            'title' => 'Notifications',
            'user' => $user,
            'notifications' => $this->notifications->forUser($userId, 40),
            'unreadCount' => $this->notifications->countUnreadForUser($userId),
            'message' => flash('message'),
            'error' => flash('error'),
            'token' => generate_form_token('mark-notifications-read'),
        ]);
    }

    public function open(): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);
        $id = (int) ($_GET['id'] ?? 0);
        $notification = $id > 0 ? $this->notifications->findForUser($id, $userId) : null;

        if (!$notification) {
            flash('error', 'Notification not found.');
            redirect('notifications');
        }

        $this->notifications->markAsRead($id, $userId);
        $actionUrl = trim((string) ($notification['action_url'] ?? ''));

        if ($actionUrl !== '') {
            redirect_to_url($actionUrl);
        }

        redirect('notifications');
    }

    public function markAllRead(): void
    {
        $user = current_user();
        $userId = (int) ($user['id'] ?? 0);
        $token = trim($_POST['form_token'] ?? '');

        if (!consume_form_token('mark-notifications-read', $token)) {
            flash('error', 'That notification action has already been submitted.');
            redirect('notifications');
        }

        $this->notifications->markAllReadForUser($userId);
        flash('message', 'All notifications were marked as read.');
        redirect('notifications');
    }
}
