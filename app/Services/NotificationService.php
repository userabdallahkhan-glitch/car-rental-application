<?php

namespace App\Services;

use App\Mail\BookingStatusMail;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\NotificationLog;
use App\Models\Setting;
use App\Services\Sms\SmsGatewayManager;
use App\Support\Money;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function __construct(
        private readonly SmsGatewayManager $sms,
    ) {}

    public function sendBookingConfirmed(Booking $booking): void
    {
        $booking->loadMissing('car');
        $total = Money::format($booking->total);

        $this->queueEmail(
            to: $booking->guest_email,
            template: 'booking_confirmed',
            subject: "Booking Confirmed: {$booking->reference}",
            heading: 'Your Booking is Confirmed',
            body: "Thank you {$booking->guest_name}, your reservation {$booking->reference} is confirmed.",
            details: [
                'Reference' => $booking->reference,
                'Vehicle' => $booking->car->getTranslation('name', 'en'),
                'Pickup' => $booking->pickup_at->format('d M Y H:i'),
                'Return' => $booking->return_at->format('d M Y H:i'),
                'Total' => $total,
            ],
        );

        $smsText = "Prima Car Rental: Booking {$booking->reference} confirmed for {$booking->pickup_at->format('d M H:i')}. Total: {$total}.";
        $this->sendSms($booking->guest_phone, 'booking_confirmed_sms', $smsText);
    }

    public function sendBookingCancelled(Booking $booking): void
    {
        $refund = Money::format($booking->refund_amount);

        $this->queueEmail(
            to: $booking->guest_email,
            template: 'booking_cancelled',
            subject: "Booking Cancelled: {$booking->reference}",
            heading: 'Booking Cancelled / Refund Update',
            body: "Hello {$booking->guest_name}, your booking {$booking->reference} has been cancelled.",
            details: [
                'Reference' => $booking->reference,
                'Status' => $booking->status->label(),
                'Refund Amount' => $refund,
            ],
        );
    }

    public function sendBookingModified(Booking $booking): void
    {
        $this->queueEmail(
            to: $booking->guest_email,
            template: 'booking_modified',
            subject: "Booking Dates Updated: {$booking->reference}",
            heading: 'Booking Dates Modified',
            body: "Hello {$booking->guest_name}, your booking {$booking->reference} dates have been updated.",
            details: [
                'Reference' => $booking->reference,
                'New Pickup' => $booking->pickup_at->format('d M Y H:i'),
                'New Return' => $booking->return_at->format('d M Y H:i'),
            ],
        );
    }

    public function sendEnquiryReceived(Enquiry $enquiry): void
    {
        $adminEmail = (string) Setting::getValue('support_email', 'info@primacars.bh');

        $this->queueEmail(
            to: $adminEmail,
            template: 'enquiry_received',
            subject: "New Rental Enquiry from {$enquiry->name}",
            heading: 'New Rental Enquiry',
            body: $enquiry->message,
            details: [
                'Name' => $enquiry->name,
                'Email' => $enquiry->email,
                'Phone' => $enquiry->phone,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function queueEmail(
        string $to,
        string $template,
        string $subject,
        string $heading,
        string $body,
        array $details = []
    ): void {
        try {
            Mail::to($to)->queue(new BookingStatusMail($subject, $heading, $body, $details));

            NotificationLog::query()->create([
                'channel' => 'email',
                'to' => $to,
                'template' => $template,
                'status' => 'queued',
                'payload' => ['subject' => $subject, 'details' => $details],
            ]);
        } catch (\Throwable $e) {
            NotificationLog::query()->create([
                'channel' => 'email',
                'to' => $to,
                'template' => $template,
                'status' => 'failed',
                'payload' => ['subject' => $subject],
                'error_message' => $e->getMessage(),
            ]);
        }
    }

    private function sendSms(string $to, string $template, string $message): void
    {
        try {
            $ok = $this->sms->driver()->send($to, $message);

            NotificationLog::query()->create([
                'channel' => 'sms',
                'to' => $to,
                'template' => $template,
                'status' => $ok ? 'sent' : 'failed',
                'payload' => ['message' => $message],
            ]);
        } catch (\Throwable $e) {
            NotificationLog::query()->create([
                'channel' => 'sms',
                'to' => $to,
                'template' => $template,
                'status' => 'failed',
                'payload' => ['message' => $message],
                'error_message' => $e->getMessage(),
            ]);
        }
    }
}
