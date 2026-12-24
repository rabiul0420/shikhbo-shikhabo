<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Services\SmsService;

Artisan::command('sms:send {phone}', function (SmsService $sms) {
    $message = $this->ask('Message');
    if (! $this->confirm('Send a paid SMS to '.$this->argument('phone').'?')) {
        return 1;
    }
    $this->info('Accepted by SMS Bangla. ID '.$sms->send($this->argument('phone'), (string) $message));
})->purpose('Send one SMS through SMS Bangla');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
