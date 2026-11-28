<?php

namespace Anpr\LaravelSdk\Tests;

use Anpr\LaravelSdk\Data\DetectionResult;
use Anpr\LaravelSdk\Enums\Country;
use Anpr\LaravelSdk\Facades\Anpr;
use Illuminate\Support\Facades\Http;

class FakeTest extends TestCase
{
    public function test_fake_records_calls_without_http(): void
    {
        Http::fake();
        $fake = Anpr::fake();

        $uae = Anpr::detect('car.jpg', ['camera_id' => 'gate-01'], ['plate_only' => true]);
        $uk  = Anpr::detectCountry(Country::UnitedKingdom, 'car.jpg');
        Anpr::read('plate.jpg');
        Anpr::car('car.jpg');
        Anpr::usage();

        Http::assertNothingSent();

        $this->assertSame('S 2393', $uae->firstPlate()->text->fullEn());
        $this->assertSame('YF 15 ZGV', $uk->firstPlate()->text->fullEn());

        $fake->assertDetectCalled(times: 1)
            ->assertDetectCalledWithParams(['camera_id' => 'gate-01'])
            ->assertDetectCalledWithOptions(['plate_only' => true])
            ->assertDetectCountryCalled('uk', times: 1)
            ->assertCalled('read')
            ->assertCalled('car', 1)
            ->assertUsageCalled();
    }

    public function test_fake_returns_custom_detection(): void
    {
        $fake = Anpr::fake();

        $fake->fakeDetection(DetectionResult::fromArray([
            'success'      => true,
            'plates_found' => 1,
            'plates'       => [[
                'plate_id' => 0,
                'text'     => ['plate_code_en' => '', 'plate_number_en' => 'BK 24 XRF'],
                'attributes' => ['country' => 'uk', 'type' => 'current'],
            ]],
        ]));

        $this->assertSame(['BK 24 XRF'], Anpr::detectCountry('uk', 'car.jpg')->plateTexts());
        $fake->assertDetectCountryCalled();
    }

    public function test_nothing_called(): void
    {
        Anpr::fake()->assertNothingCalled();
    }
}
