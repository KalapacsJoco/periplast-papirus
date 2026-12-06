<?php

namespace Tests\Feature;

use App\Notifications\ManagerRequestForwardedNotification;
use App\Support\ManagerRequestMailer;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ManagerRequestMailerTest extends TestCase
{
    public function test_transport_failure_is_reported_and_returned(): void
    {
        config(['mail.default' => 'smtp', 'papirus.manager_email' => 'manager@example.test']);
        Exceptions::fake();
        Notification::shouldReceive('send')->once()
            ->withArgs(fn (AnonymousNotifiable $recipient) => $recipient->routeNotificationFor('mail') === 'manager@example.test')
            ->andThrow(new TransportException('Connection timed out'));

        $sent = app(ManagerRequestMailer::class)->send($this->notification());

        $this->assertFalse($sent);
        Exceptions::assertReported(TransportException::class);
    }

    public function test_missing_recipient_and_non_delivering_mailer_are_reported(): void
    {
        Exceptions::fake();
        config(['mail.default' => 'smtp', 'papirus.manager_email' => null]);
        $this->assertFalse(app(ManagerRequestMailer::class)->send($this->notification()));
        config(['mail.default' => 'log', 'papirus.manager_email' => 'manager@example.test']);
        $this->assertFalse(app(ManagerRequestMailer::class)->send($this->notification()));
        Exceptions::assertReportedCount(2);
        Exceptions::assertReported(RuntimeException::class);
    }

    private function notification(): ManagerRequestForwardedNotification
    {
        return new ManagerRequestForwardedNotification('Test', 1, 'Requester', 'Coordinator', 'Machine', 'Reason');
    }
}
