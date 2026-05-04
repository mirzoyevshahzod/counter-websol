<?php
declare(strict_types=1);

namespace App\Telegram;

use danog\MadelineProto\EventHandler;

class MyEventHandler extends EventHandler
{
    public function onUpdateNewMessage($update): void
    {
        $this->process($update);
    }

    public function onUpdateNewChannelMessage($update): void
    {
        $this->process($update);
    }

    private function process($update): void
    {
        $msg = $update['message'] ?? null;
        if (!$msg) return;

        $message   = $msg['message'] ?? $msg['media']['caption'] ?? null;
        $messageId = $msg['id'] ?? null;
        $peer      = $msg['peer_id'] ?? null;

        if (!$message || !$messageId || !$peer) return;

        // 🔥 FAST FILTER (performance uchun)
        if (!preg_match('/[A-Z]{3}\d{5}/', $message)) {
            return;
        }

        // 🔥 JOB dispatch
        \App\Jobs\ProcessTelegramMessage::dispatch([
            'message'    => $message,
            'message_id' => $messageId,
            'peer'       => $peer,
        ]);
    }
}
