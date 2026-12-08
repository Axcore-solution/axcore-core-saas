<?php

namespace Axcore\CoreSaas\Mail;

use Illuminate\Support\Facades\Mail;

/** Sends the support e-mails. Test accounts (@axcore-e2e.test) never produce mail. */
class SupportNotifier
{
    public static function isTestAddress(string $email): bool
    {
        return str_ends_with(strtolower($email), '@axcore-e2e.test');
    }

    /** Tells the Axcore team about a new ticket or a customer reply. Reply-To is the customer. */
    public static function team(array $ticket, string $message, string $businessName, bool $isReply): void
    {
        $email = (string) ($ticket['requester_email'] ?? '');

        if (self::isTestAddress($email)) {
            return;
        }

        $product = ucfirst((string) config('core-saas.product'));
        $urgent = ($ticket['priority'] ?? '') === 'high' ? '[URGENT] ' : '';
        $subject = $urgent."[{$product}] ".($isReply ? 'Customer reply' : 'New ticket')." {$ticket['number']}: {$ticket['subject']}";

        self::send((string) config('core-saas.support.email'), $subject, [
            'heading' => ($isReply ? 'Customer replied on ' : 'New support ticket ').$ticket['number'],
            'lines' => [
                "Product: {$product}",
                "Business: {$businessName}",
                'From: '.($ticket['requester_name'] ?? '')." <{$email}>",
                'Category: '.($ticket['category'] ?? '').' · Priority: '.($ticket['priority'] ?? ''),
            ],
            'quote' => $message,
            'url' => rtrim((string) config('core-saas.license_server.url'), '/').'/support',
            'button' => 'Open the support desk',
        ], $email);
    }

    /** Tells the customer that our team answered, resolved or closed their ticket. */
    public static function customer(array $push): void
    {
        $email = (string) $push['requester_email'];

        if (self::isTestAddress($email)) {
            return;
        }

        $product = ucfirst((string) config('core-saas.product'));
        $replied = $push['event'] === 'ticket.reply';
        $params = ['number' => $push['ticket_number'], 'subject' => $push['subject'], 'product' => $product, 'name' => $push['requester_name']];

        self::send($email, __($replied ? 'core-saas::support.mail_reply_subject' : 'core-saas::support.mail_resolved_subject', $params), [
            'heading' => __('core-saas::support.mail_hello', $params),
            'lines' => [__($replied ? 'core-saas::support.mail_reply_intro' : 'core-saas::support.mail_resolved_intro', $params)],
            'quote' => $replied ? (string) $push['message'] : null,
            'url' => route('support.show', (int) $push['ticket_id']),
            'button' => __('core-saas::support.mail_button'),
        ], (string) config('core-saas.support.email'));
    }

    private static function send(string $to, string $subject, array $data, string $replyTo): void
    {
        Mail::send('core-saas::mail.support', $data, function ($mail) use ($to, $subject, $replyTo) {
            $mail->to($to)->subject($subject);
            if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                $mail->replyTo($replyTo);
            }
        });
    }
}
