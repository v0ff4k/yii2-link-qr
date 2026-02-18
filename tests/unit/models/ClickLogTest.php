<?php

namespace tests\unit\models;

use Codeception\Test\Unit;
use app\models\ClickLog;
use app\models\ShortLink;

class ClickLogTest extends Unit
{
    protected $tester;

    protected function _before()
    {
        ClickLog::deleteAll();
        ShortLink::deleteAll();
    }

    public function testClickLogValidation()
    {
        $model = new ClickLog();

        // Тест без обязательных полей
        $this->assertFalse($model->validate(), 'Модель не должна валидироваться без обязательных полей');

        // Тест с валидными данными
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $model->short_link_id = $link->id;
        $model->ip_address = '127.0.0.1';
        
        $this->assertTrue($model->validate(), 'Модель должна валидироваться с валидными данными');
    }

    public function testIpAddressRequired()
    {
        $model = new ClickLog();
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $model->short_link_id = $link->id;
        // IP не установлен

        $this->assertFalse($model->validate(), 'IP адрес обязателен');
        $this->assertArrayHasKey('ip_address', $model->errors);
    }

    public function testShortLinkIdRequired()
    {
        $model = new ClickLog();
        $model->ip_address = '127.0.0.1';
        // short_link_id не установлен

        $this->assertFalse($model->validate(), 'ID ссылки обязателен');
        $this->assertArrayHasKey('short_link_id', $model->errors);
    }

    public function testClickLogSave()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $log = new ClickLog();
        $log->short_link_id = $link->id;
        $log->ip_address = '127.0.0.1';
        $log->user_agent = 'Test User Agent';

        $this->assertTrue($log->save(), 'Лог должен сохраняться');
        $this->assertNotNull($log->id, 'ID должен быть установлен после сохранения');
        $this->assertNotNull($log->created_at, 'Дата создания должна быть установлена');
    }

    public function testGetShortLinkRelation()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $log = new ClickLog();
        $log->short_link_id = $link->id;
        $log->ip_address = '127.0.0.1';
        $log->save();

        $this->assertInstanceOf(ShortLink::class, $log->shortLink);
        $this->assertEquals($link->id, $log->shortLink->id);
    }

    public function testIpAddressMaxLength()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $log = new ClickLog();
        $log->short_link_id = $link->id;
        $log->ip_address = str_repeat('1', 50); // Превышает лимит в 45 символов

        $this->assertFalse($log->validate(), 'IP адрес не должен превышать 45 символов');
    }

    public function testUserAgentMaxLength()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->save();

        $log = new ClickLog();
        $log->short_link_id = $link->id;
        $log->ip_address = '127.0.0.1';
        $log->user_agent = str_repeat('a', 300); // Превышает лимит в 255 символов

        $this->assertFalse($log->validate(), 'User Agent не должен превышать 255 символов');
    }
}
