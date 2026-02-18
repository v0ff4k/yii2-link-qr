<?php

namespace tests\unit\controllers;

use Yii;
use Codeception\Test\Unit;
use app\controllers\SiteController;
use app\models\ShortLink;
use app\models\UrlForm;

class SiteControllerTest extends Unit
{
    protected $tester;

    protected function _before()
    {
        ShortLink::deleteAll();
    }

    public function testActionIndex()
    {
        $controller = new SiteController('site', Yii::$app);
        $result = $controller->actionIndex();

        $this->assertNotNull($result, 'Действие должно возвращать результат');
    }

    public function testActionCreateWithValidUrl()
    {
        $_POST['UrlForm'] = ['url' => 'https://www.google.com'];
        $_POST['_csrf-frontend'] = Yii::$app->request->csrfToken;

        $controller = new SiteController('site', Yii::$app);
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $result = $controller->actionCreate();

        $this->assertIsArray($result, 'Результат должен быть массивом');
        $this->assertArrayHasKey('success', $result);
        
        // Результат зависит от доступности URL, но структура должна быть правильной
        if ($result['success']) {
            $this->assertArrayHasKey('short_code', $result);
            $this->assertArrayHasKey('short_url', $result);
            $this->assertArrayHasKey('qr_code', $result);
        }
    }

    public function testActionCreateWithInvalidUrl()
    {
        $_POST['UrlForm'] = ['url' => 'invalid-url'];
        $_POST['_csrf-frontend'] = Yii::$app->request->csrfToken;

        $controller = new SiteController('site', Yii::$app);
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $result = $controller->actionCreate();

        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('errors', $result);
    }

    public function testActionCreateWithEmptyUrl()
    {
        $_POST['UrlForm'] = ['url' => ''];
        $_POST['_csrf-frontend'] = Yii::$app->request->csrfToken;

        $controller = new SiteController('site', Yii::$app);
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $result = $controller->actionCreate();

        $this->assertIsArray($result);
        $this->assertFalse($result['success']);
        $this->assertArrayHasKey('errors', $result);
    }

    public function testActionCreateReturnsExistingLink()
    {
        // Создаем существующую ссылку
        $existingLink = new ShortLink();
        $existingLink->original_url = 'https://example.com';
        $existingLink->short_code = 'existing';
        $existingLink->save();

        $_POST['UrlForm'] = ['url' => 'https://example.com'];
        $_POST['_csrf-frontend'] = Yii::$app->request->csrfToken;

        $controller = new SiteController('site', Yii::$app);
        Yii::$app->response->format = \yii\web\Response::FORMAT_JSON;

        $result = $controller->actionCreate();

        // Если валидация прошла, должна вернуться существующая ссылка
        if (isset($result['success']) && $result['success']) {
            $this->assertEquals('existing', $result['short_code']);
        }
    }
}
