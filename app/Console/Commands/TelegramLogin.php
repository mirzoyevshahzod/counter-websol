<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;

class TelegramLogin extends Command
{
    protected $signature = 'telegram:login {phone}';
    protected $description = 'Telegram login via MadelineProto';

    public function handle()
    {
        $settings = new Settings;
        $settings->getAppInfo()
            ->setApiId(env('TG_API_ID'))
            ->setApiHash(env('TG_API_HASH'));

        $MadelineProto = new API(
            storage_path('app/counter_session.madeline'),
            $settings
        );

        $phone = $this->argument('phone');

        $MadelineProto->phoneLogin($phone);

        $this->info("Code yuborildi!");

        $code = $this->ask("Kod kiriting:");

        $MadelineProto->completePhoneLogin($code);

        $this->info("Login successful!");
    }
}
