<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use App\Models\Query;
use Illuminate\Support\Facades\Http;

class TelegramListener extends Command
{
    protected $signature = 'telegram:listener';
    protected $description = 'Process Telegram queries continuously';

    public function handle()
    {
        $this->info("🚀 Telegram listener started...");

        $settings = new Settings;
        $settings->getAppInfo()
            ->setApiId((int) env('TG_API_ID'))
            ->setApiHash(env('TG_API_HASH'));

        $MadelineProto = new API(
            storage_path('app/counter_session.madeline'),
            $settings
        );

        $MadelineProto->start();

        while (true) {

            // 🔍 faqat tugamagan va pending query olamiz
            $query = Query::where('check_status', 'pending')
                ->first();

            if (!$query) {
                sleep(1);
                continue;
            }

            // statusni processing qilamiz
            $query->update([
                'check_status' => 'in_progress'
            ]);

            try {
                $this->info("🔍 Searching: {$query->custom_id}");

                $results = $MadelineProto->messages->searchGlobal([
                    'q' => '#' . $query->custom_id,
                    'limit' => 100
                ]);

                $count = $results['count'] ?? count($results['messages'] ?? []);

                // ✅ DB update
                $query->update([
                    'count' => $count,
                    'check_status' => 'completed',
                ]);

                // 🌐 TASHQI API (faqat 1 marta)
                if (!$query->is_synced) {
                    try {
                        Http::withoutVerifying()->post(
                            'https://crm.zanjeer.uz/api/v1/queries/tg',
                            [
                                'custom_id' => $query->custom_id,
                                'telegram_count' => $count,
                                'telegram_group_count' => 331
                            ]
                        );

                    } catch (\Throwable $e) {
                        \Log::error("API error: " . $e->getMessage());
                    }
                }

                $this->info("✅ Done: {$query->custom_id} => {$count}");

            } catch (\Throwable $e) {

                $query->update([
                    'status' => 'error'
                ]);

                \Log::error("Telegram error: " . $e->getMessage());

                $this->error($e->getMessage());
            }

            sleep(1); // ⚠️ rate limit uchun
        }
    }
}