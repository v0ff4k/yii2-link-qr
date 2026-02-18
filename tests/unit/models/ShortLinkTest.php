<?php

namespace tests\unit\models;

use Yii;
use Codeception\Test\Unit;
use app\models\ShortLink;
use app\models\ClickLog;

class ShortLinkTest extends Unit
{
    protected $tester;

    protected function _before()
    {
        // Очистка таблиц перед каждым тестом
        ShortLink::deleteAll();
        ClickLog::deleteAll();
    }

    public function testGenerateShortCode()
    {
        $code = ShortLink::generateShortCode(6);
        
        $this->assertEquals(6, strlen($code), 'Длина кода должна быть 6 символов');
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $code, 'Код должен содержать только буквы и цифры');
    }

    public function testGenerateShortCodeUniqueness()
    {
        $code1 = ShortLink::generateShortCode(6);
        $code2 = ShortLink::generateShortCode(6);

        $this->assertNotEquals($code1, $code2, 'Сгенерированные коды должны быть уникальными');
    }

    public function testGenerateShortCodeDifferentLengths()
    {
        $code6 = ShortLink::generateShortCode(6);
        $code8 = ShortLink::generateShortCode(8);

        $this->assertEquals(6, strlen($code6));
        $this->assertEquals(8, strlen($code8));
    }

    public function testShortLinkValidation()
    {
        $model = new ShortLink();

        // Тест без обязательных полей
        $this->assertFalse($model->validate(), 'Модель не должна валидироваться без обязательных полей');

        // Тест с валидными данными
        $model->original_url = 'https://example.com';
        $model->short_code = 'test123';
        $this->assertTrue($model->validate(), 'Модель должна валидироваться с валидными данными');
    }

    public function testShortCodeUniqueness()
    {
        $link1 = new ShortLink();
        $link1->original_url = 'https://example.com';
        $link1->short_code = 'unique1';
        $link1->save();

        $link2 = new ShortLink();
        $link2->original_url = 'https://example2.com';
        $link2->short_code = 'unique1'; // Дубликат

        $this->assertFalse($link2->validate(), 'Короткий код должен быть уникальным');
        $this->assertArrayHasKey('short_code', $link2->errors);
    }

    public function testShortLinkSave()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->clicks_count = 0;
        $link->is_active = true;

        $this->assertTrue($link->save(), 'Ссылка должна сохраняться');
        $this->assertNotNull($link->id, 'ID должен быть установлен после сохранения');
        $this->assertNotNull($link->created_at, 'Дата создания должна быть установлена');
    }

    public function testGetQrCodeBase64()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $qrCode = $link->getQrCodeBase64();
        
        $this->assertNotEmpty($qrCode, 'QR код должен быть сгенерирован');
        $this->assertIsString($qrCode, 'QR код должен быть строкой');
    }

    public function testLogClick()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->clicks_count = 0;
        $link->save();

        $initialCount = $link->clicks_count;
        $initialLogsCount = count($link->logs);

        $link->logClick();

        $link->refresh();
        $this->assertEquals($initialCount + 1, $link->clicks_count, 'Счетчик должен увеличиться на 1');
        $this->assertGreaterThan($initialLogsCount, count($link->logs), 'Должен быть создан новый лог');
    }

    public function testGetLogsRelation()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $log = new ClickLog();
        $log->short_link_id = $link->id;
        $log->ip_address = '127.0.0.1';
        $log->save();

        $this->assertCount(1, $link->logs, 'Должна быть одна связь с логами');
        $this->assertInstanceOf(ClickLog::class, $link->logs[0]);
    }
}
