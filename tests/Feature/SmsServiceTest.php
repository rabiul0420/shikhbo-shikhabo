<?php

namespace Tests\Feature;

use App\Services\SmsService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SmsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['sms.enabled' => true, 'sms.key' => 'test', 'sms.sender' => 'sender']);
        Http::preventStrayRequests();
    }

    public function test_bangla_sms(): void
    {
        Http::fake(['api.smsbangla.com.bd/*' => Http::response(['response' => [['status' => 0, 'id' => 42]]])]);
        $this->assertSame('42', app(SmsService::class)->send('01700000000', 'পরীক্ষা'));
        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['msisdn'] === '8801700000000' && $request['smsformat'] === 8
            && $request['smstext'] === 'পরীক্ষা');
    }

    public function test_rejected_sms(): void
    {
        Http::fake(['*' => Http::response(['response' => [['status' => 106]]])]);
        $this->expectExceptionMessage('Status 106');
        app(SmsService::class)->send('+8801700000000', 'Hello');
    }

    public function test_disabled_gateway(): void
    {
        config(['sms.enabled' => false]);
        $this->expectExceptionMessage('disabled');
        app(SmsService::class)->send('01700000000', 'Hello');
    }
}
