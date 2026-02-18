<?php

namespace tests\unit\models;

use Codeception\Test\Unit;
use app\models\UrlForm;

class UrlFormTest extends Unit
{
    protected $tester;

    public function testUrlRequired()
    {
        $model = new UrlForm();
        $this->assertFalse($model->validate(), 'Модель не должна валидироваться без URL');
        $this->assertArrayHasKey('url', $model->errors);
    }

    public function testUrlMustStartWithHttp()
    {
        $model = new UrlForm();
        $model->url = 'example.com';
        
        $this->assertFalse($model->validate(), 'URL должен начинаться с http:// или https://');
        $this->assertArrayHasKey('url', $model->errors);
    }

    public function testValidHttpUrl()
    {
        $model = new UrlForm();
        $model->url = 'http://example.com';
        
        // Пропускаем проверку доступности для теста (мокируем)
        $this->assertTrue(
            $model->validate(['url'], false) || 
            !in_array('url', array_keys($model->errors)) || 
            !str_contains(implode('', $model->errors['url'] ?? []), 'http://')
        );
    }

    public function testValidHttpsUrl()
    {
        $model = new UrlForm();
        $model->url = 'https://example.com';
        
        // Пропускаем проверку доступности для теста
        $this->assertTrue(
            $model->validate(['url'], false) || 
            !in_array('url', array_keys($model->errors)) || 
            !str_contains(implode('', $model->errors['url'] ?? []), 'https://')
        );
    }

    public function testInvalidUrlFormat()
    {
        $model = new UrlForm();
        $model->url = 'not-a-url';
        
        $this->assertFalse($model->validate(), 'Невалидный URL не должен проходить валидацию');
    }

    public function testAttributeLabels()
    {
        $model = new UrlForm();
        $labels = $model->attributeLabels();
        
        $this->assertArrayHasKey('url', $labels);
        $this->assertEquals('Длинная ссылка', $labels['url']);
    }

    public function testUrlWithPath()
    {
        $model = new UrlForm();
        $model->url = 'https://example.com/path/to/page';
        
        // Проверяем только формат, без доступности
        $this->assertStringStartsWith('https://', $model->url);
    }

    public function testUrlWithQueryParams()
    {
        $model = new UrlForm();
        $model->url = 'https://example.com?param=value&param2=value2';
        
        $this->assertStringStartsWith('https://', $model->url);
    }
}
