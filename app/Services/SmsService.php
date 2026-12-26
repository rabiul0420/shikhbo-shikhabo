<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class SmsService
{
    public function send(string $phone, string $message): string
    {
        if (! config('sms.enabled') || ! config('sms.key') || ! config('sms.sender')) {
            throw new RuntimeException('SMS gateway is disabled or incomplete.');
        }

        if (! preg_match('/^(?:\+?88)?(01[3-9][0-9]{8})$/D', trim($phone), $matches) || trim($message) === '') {
            throw new InvalidArgumentException('Provide one Bangladesh mobile number and a message.');
        }

        $data = [
            'apikey' => config('sms.key'),
            'sender' => config('sms.sender'),
            'msisdn' => '88'.$matches[1],
            'smstext' => $message,
        ];
        if (! mb_check_encoding($message, 'ASCII')) {
            $data['smsformat'] = 8;
        }

        // A timed-out submission may already have been accepted. Never retry automatically.
        $client = Http::asForm()->withoutRedirecting()->connectTimeout(10)->timeout(30);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            // Trust the Windows certificate store while keeping TLS verification enabled.
            $client->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }
        $started = hrtime(true);
        try {
            $result = $client->post('https://api.smsbangla.com.bd/smsapiv3', $data);
        } catch (ConnectionException $exception) {
            preg_match('/cURL error (\d+)/', $exception->getMessage(), $match);
            Log::warning('SMS Bangla connection failed', [
                'curl_code' => isset($match[1]) ? (int) $match[1] : null,
                'elapsed_ms' => (int) ((hrtime(true) - $started) / 1e6),
            ]);
            throw new RuntimeException('SMS delivery unknown. Check the panel before retrying.', (int) ($match[1] ?? 0));
        }

        $row = $result->json('response.0');
        if (! $result->successful() || ! in_array($row['status'] ?? null, [0, '0'], true) || empty($row['id'])) {
            $status = $row['status'] ?? null;
            Log::warning('SMS Bangla acceptance unconfirmed', [
                'http_status' => $result->status(),
                'gateway_status' => is_numeric($status) ? (int) $status : null,
            ]);
            throw new RuntimeException('SMS acceptance unconfirmed. Status '.(is_numeric($status) ? $status : 'unknown'), (int) $status);
        }

        return (string) $row['id'];
    }
}
