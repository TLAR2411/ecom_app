<?php

namespace App\Services;

class TelegramService
{
    /**
     * Fetches and calculates detailed information for a given loan.
     *
     * @param int $loanId
     * @return array
     */
    public function sendMessage($message, $groupIds = null)
    {
        $token = env("TELEGRAM_BOT_TOKEN");
        $api_url = "https://api.telegram.org/bot{$token}/sendMessage";

        $sent_all_successfully = true;

        foreach ($groupIds as $group) {
            $data = [
                'chat_id' => $group,
                'text' => $message,
                'parse_mode' => 'Markdown',
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $api_url);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

            $response = curl_exec($ch);
            $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($response === false || $http_status !== 200) {
                // Log the error for debugging
                error_log("Failed to send message to group {$group}. HTTP status: {$http_status}, cURL error: " . curl_error($ch));
                $sent_all_successfully = false;
            }

            curl_close($ch);
        }

        return $sent_all_successfully;
    }
}
