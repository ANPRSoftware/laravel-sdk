<?php

namespace Anpr\LaravelSdk\Tests;

use Anpr\LaravelSdk\Enums\Country;
use Anpr\LaravelSdk\Exceptions\AuthenticationException;
use Anpr\LaravelSdk\Exceptions\InsufficientBalanceException;
use Anpr\LaravelSdk\Exceptions\InvalidImageException;
use Anpr\LaravelSdk\Exceptions\NotFoundException;
use Anpr\LaravelSdk\Exceptions\RateLimitException;
use Anpr\LaravelSdk\Exceptions\ServerException;
use Anpr\LaravelSdk\Facades\Anpr;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class ClientTest extends TestCase
{
    public function test_detect_sends_file_params_and_options(): void
    {
        Http::fake(['*' => Http::response($this->fixture('detect-success'))]);

        $result = Anpr::detect(
            $this->image(),
            ['camera_id' => 'cam-01'],
            ['plate_only' => true, 'main_only' => false, 'camera_id' => null],
        );

        Http::assertSent(function (Request $request) {
            $parts = collect($request->data())->keyBy('name');

            return $request->method() === 'POST'
                && $request->url() === 'https://api.anpr.test/v1/detect?plate_only=true&main_only=false'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $parts['file']['filename'] === 'testimage_1.jpg'
                && $parts['file']['contents'] === file_get_contents($this->image())
                && $parts['params']['contents'] === '{"camera_id":"cam-01"}';
        });

        $plate = $result->firstPlate();

        $this->assertTrue($result->hasPlates());
        $this->assertSame(1, $result->platesFound);
        $this->assertSame(2, $result->credits);
        $this->assertSame(['S 2393'], $result->plateTexts());
        $this->assertSame('S', $plate->text->plateCodeEn);
        $this->assertSame('2393', $plate->text->plate_number_en);
        $this->assertSame(0.91, $plate->text->minCharConfidence);
        $this->assertTrue($plate->text->isConfident(0.9));
        $this->assertSame(0.95, $plate->detectionConfidence);
        $this->assertSame(0.95, $plate->confidence);
        $this->assertSame('dubai', $plate->attributes->emirate);
        $this->assertSame('black', $plate->attributes->textColor);
        $this->assertSame('S', $plate->text->characters[0]->char);
        $this->assertSame(220, $plate->position->width());
        $this->assertTrue($plate->quality->isOptimal());
        $this->assertFalse($plate->isUk());
        $this->assertNull($plate->uk);
        $this->assertSame('suv', $result->body->bodyType());
        $this->assertSame('Toyota', $result->body->brand());
        $this->assertSame('Land Cruiser', $result->body->model());
        $this->assertSame('white', $result->body->colorName());
        $this->assertSame('front', $result->body->viewAngle());
        $this->assertFalse($result->hasUnlicensedPlates());
        $this->assertEquals($this->fixture('detect-success'), $result->toArray());
    }

    public function test_detect_country_reads_uk_plates(): void
    {
        Http::fake(['*' => Http::response($this->fixture('detect-uk'))]);

        $result = Anpr::detectCountry(Country::UnitedKingdom, $this->image(), [], ['plate_only' => true]);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/detect/uk?plate_only=true');

        $plate = $result->firstPlate();

        $this->assertTrue($plate->isUk());
        $this->assertSame('YF 15 ZGV', $plate->text->fullEn());
        $this->assertSame('', $plate->text->fullAr());
        $this->assertSame('current', $plate->attributes->type);
        $this->assertTrue($plate->uk->isValid());
        $this->assertSame('Leeds', $plate->uk->region);
        $this->assertSame('2015-03', $plate->uk->periodFrom);
        $this->assertNull($result->body);
    }

    public function test_detect_country_accepts_strings(): void
    {
        Http::fake(['*' => Http::response($this->fixture('detect-success'))]);

        Anpr::detectCountry(' UAE ', $this->image());

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/detect/uae');
    }

    public function test_read_car_and_body(): void
    {
        Http::fake([
            '*/v1/read*' => Http::response($this->fixture('read-success')),
            '*/v1/car*'  => Http::response($this->fixture('car-success')),
            '*/v1/body'  => Http::response($this->fixture('car-success')),
        ]);

        $read = Anpr::read(file_get_contents($this->image()), [], ['plate_attributes' => false]);
        $car  = Anpr::car(new \SplFileInfo($this->image()), ['car_model' => false]);
        $body = Anpr::body(fopen($this->image(), 'r'));

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/read?plate_attributes=false');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/car?car_model=false');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/body'
            && collect($r->data())->keyBy('name')['file']['contents'] === file_get_contents($this->image()));

        $this->assertSame('S 2393', (string) $read->text);
        $this->assertSame('uae', $read->attributes->country);
        $this->assertSame(1, $read->credits);
        $this->assertSame('Porsche', $car->body->brand());
        $this->assertSame('coupe', $body->body->bodyType());
        $this->assertSame(1100, $car->body->boundingBox()->width());
    }

    public function test_frames(): void
    {
        Http::fake([
            '*/v1/frames?*' => Http::response(['success' => true, 'job_id' => 'abc123', 'status' => 'queued'], 202),
            '*/v1/frames/abc123' => Http::response([
                'job_id' => 'abc123',
                'status' => 'done',
                'result' => $this->fixture('detect-uk'),
            ]),
            '*/v1/frames' => Http::response(['queue_depth' => 3]),
        ]);

        $job = Anpr::submitFrame($this->image(), ['lane' => 'entry'], [
            'camera_id' => 'cam-01',
            'country'   => Country::UnitedKingdom,
        ]);

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/frames?camera_id=cam-01&country=uk');

        $this->assertSame('abc123', $job->jobId);
        $this->assertTrue($job->isPending());
        $this->assertNull($job->result());

        $done = Anpr::frame($job->jobId);

        $this->assertTrue($done->isDone());
        $this->assertFalse($done->isPending());
        $this->assertSame('YF 15 ZGV', $done->result()->firstPlate()->text->fullEn());
        $this->assertSame(['queue_depth' => 3], Anpr::frameQueue());
    }

    public function test_frame_with_wait_returns_the_detection(): void
    {
        Http::fake(['*' => Http::response($this->fixture('detect-success'))]);

        $job = Anpr::submitFrame($this->image(), [], ['wait' => 30]);

        $this->assertTrue($job->isDone());
        $this->assertSame(['S 2393'], $job->result()->plateTexts());
    }

    public function test_plate_logo_returns_the_image(): void
    {
        Http::fake(['*' => Http::response('JPEGBYTES', 200, [
            'Content-Type'   => 'image/jpeg',
            'X-Plate-Bbox'   => '302,802,899,970',
            'X-Logo-Clipped' => '0',
        ])]);

        $result = Anpr::plateLogo($this->image(), $this->image(), ['logo_scale' => 1.3, 'fit' => 'contain']);

        Http::assertSent(function (Request $request) {
            $parts = collect($request->data())->keyBy('name');

            return $request->url() === 'https://api.anpr.test/v1/plate-logo'
                && isset($parts['file'], $parts['logo'])
                && $parts['logo_scale']['contents'] === '1.3'
                && $parts['fit']['contents'] === 'contain';
        });

        $this->assertSame('JPEGBYTES', $result->image);
        $this->assertSame('302,802,899,970', $result->header('X-Plate-Bbox'));
        $this->assertFalse($result->logoClipped());
    }

    public function test_usage_and_health(): void
    {
        Http::fake([
            '*/v1/usage*' => Http::response($this->fixture('usage-free')),
            '*/health'    => Http::response(['status' => 'healthy', 'models' => ['ocr' => true]]),
        ]);

        $usage  = Anpr::usage(days: 7);
        $health = Anpr::health();

        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/v1/usage?days=7');
        Http::assertSent(fn (Request $r) => $r->url() === 'https://api.anpr.test/health'
            && ! $r->hasHeader('Authorization'));

        $this->assertSame('free', $usage->tier);
        $this->assertSame(94, $usage->creditsRemaining());
        $this->assertSame(997, $usage->requestsRemaining());
        $this->assertSame(20, $usage->rateLimitPerMinute());
        $this->assertSame(3, $usage->usageThisMonth['requests']);
        $this->assertSame(2, $usage->dailyUsage[0]->platesDetected);
        $this->assertTrue($health->isHealthy());
        $this->assertTrue($health->models['ocr']);
    }

    public function test_errors_map_to_exceptions(): void
    {
        $cases = [
            [400, ['detail' => 'Invalid image'], InvalidImageException::class],
            [401, ['detail' => 'Invalid API key'], AuthenticationException::class],
            [404, ['detail' => 'Job not found'], NotFoundException::class],
            [422, ['detail' => [['loc' => ['body', 'file'], 'msg' => 'Field required', 'type' => 'missing']]], InvalidImageException::class],
            [500, ['detail' => 'Server error'], ServerException::class],
        ];

        foreach ($cases as [$status, $body, $class]) {
            Http::swap(new \Illuminate\Http\Client\Factory());
            Http::fake(['*' => Http::response($body, $status)]);

            try {
                Anpr::detect($this->image());
                $this->fail("Expected {$class} for HTTP {$status}.");
            } catch (\Anpr\LaravelSdk\Exceptions\AnprException $e) {
                $this->assertInstanceOf($class, $e);
                $this->assertSame($status, $e->getCode());
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_out_of_credits_and_rate_limit(): void
    {
        Http::fake(['*' => Http::response(['detail' => 'Out of credits. Required: 2, remaining: 0. Top up to continue.'], 402)]);

        try {
            Anpr::detect($this->image());
            $this->fail('Expected InsufficientBalanceException.');
        } catch (InsufficientBalanceException $e) {
            $this->assertSame(2.0, $e->required);
            $this->assertSame(0.0, $e->available);
        }

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake(['*' => Http::response(['detail' => 'Rate limit exceeded.'], 429, ['Retry-After' => '42'])]);

        try {
            Anpr::detect($this->image());
            $this->fail('Expected RateLimitException.');
        } catch (RateLimitException $e) {
            $this->assertSame(42, $e->retryAfterSeconds);
        }
    }

    public function test_server_errors_are_retried_with_the_image_resent(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['detail' => 'Server error'], 500)
            ->push($this->fixture('detect-no-plates')),
        ]);

        $result = Anpr::detect(fopen($this->image(), 'r'));

        $this->assertFalse($result->hasPlates());
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $r) => collect($r->data())->keyBy('name')['file']['contents']
            === file_get_contents($this->image()));
    }

    public function test_unreadable_image_is_rejected_before_any_request(): void
    {
        Http::fake();

        $this->expectException(InvalidImageException::class);

        try {
            Anpr::detect(null);
        } finally {
            Http::assertNothingSent();
        }
    }
}
