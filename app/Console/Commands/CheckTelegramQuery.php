<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use Illuminate\Support\Facades\Http;
use App\Models\Query;
use Illuminate\Support\Facades\Cache;

class CheckTelegramQuery extends Command
{
    protected $signature = 'telegram:check {custom_id}';
    protected $description = 'Check Telegram by custom_id (manual)';

    public function handle()
    {
        $customId = $this->argument('custom_id');

        $this->info("🚀 Checking Telegram for: #{$customId}");

        $lock = Cache::lock('madeline-lock', 60);

        if (!$lock->get()) {
            $this->warn("Skipped: {$customId} (another process running)");
            return;
        }


        $settings = new Settings;

        $settings->getAppInfo()
            ->setApiId((int) env('TG_API_ID'))
            ->setApiHash(env('TG_API_HASH'));

        $MadelineProto = new API(
            storage_path('app/session.madeline'),
            $settings
        );

        $MadelineProto->start();

        

        try {
            $results = $MadelineProto->messages->searchGlobal([
                'q' => '#' . $customId,
                'limit' => 100
            ]);

             $count = $count = $results['count'] ?? count($results['messages'] ?? []);

            // API ga yuborish
            $response = Http::withoutVerifying()
                ->post('https://crm.zanjeer.uz/api/v1/queries/tg', [
                    'custom_id' => $customId,
                    'telegram_group_count' => 331,
                    'telegram_count' => $count
                ]);

            $query = Query::query()->where('custom_id', $customId);
            $query->update([
                'count' => $count
            ]);

            $this->info("Status: " . $response->status());
            $this->info("✅ Result: {$customId} => {$count}");

        } catch (\Throwable $e) {
            \Log::error("Telegram check error: " . $e->getMessage());
            $this->error($e->getMessage());
        }
        $this->info("🎉 Done!");
    }
}
