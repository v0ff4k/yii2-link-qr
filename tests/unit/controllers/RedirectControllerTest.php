<?php

namespace tests\unit\controllers;

use Yii;
use Codeception\Test\Unit;
use app\controllers\RedirectController;
use app\models\ShortLink;
use yii\web\NotFoundHttpException;

class RedirectControllerTest extends Unit
{
    protected $tester;

    protected function _before()
    {
        ShortLink::deleteAll();
    }

    public function testActionGoWithValidCode()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'test123';
        $link->is_active = true;
        $link->clicks_count = 0;
        $link->save();

        $controller = new RedirectController('redirect', Yii::$app);
        $controller->enableCsrfValidation = false;

        $result = $controller->actionGo('test123');

        $this->assertInstanceOf(\yii\web\Response::class, $result);
        $this->assertEquals(302, $result->statusCode);
        
        $link->refresh();
        $this->assertGreaterThan(0, $link->clicks_count, 'Счетчик должен увеличиться');
    }

    public function testActionGoWithInvalidCode()
    {
        $controller = new RedirectController('redirect', Yii::$app);
        $controller->enableCsrfValidation = false;

        $this->expectException(NotFoundHttpException::class);
        $controller->actionGo('nonexistent');
    }

    public function testActionGoWithInactiveLink()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'inactive';
        $link->is_active = false;
        $link->save();

        $controller = new RedirectController('redirect', Yii::$app);
        $controller->enableCsrfValidation = false;

        $this->expectException(NotFoundHttpException::class);
        $controller->actionGo('inactive');
    }

    public function testActionGoIncrementsClickCount()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'clicktest';
        $link->is_active = true;
        $link->clicks_count = 5;
        $link->save();

        $controller = new RedirectController('redirect', Yii::$app);
        $controller->enableCsrfValidation = false;

        $controller->actionGo('clicktest');

        $link->refresh();
        $this->assertEquals(6, $link->clicks_count, 'Счетчик должен увеличиться с 5 до 6');
    }

    public function testActionGoCreatesClickLog()
    {
        $link = new ShortLink();
        $link->original_url = 'https://example.com';
        $link->short_code = 'logtest';
        $link->is_active = true;
        $link->save();

        $initialLogsCount = count($link->logs);

        $controller = new RedirectController('redirect', Yii::$app);
        $controller->enableCsrfValidation = false;

        $controller->actionGo('logtest');

        $link->refresh();
        $this->assertGreaterThan($initialLogsCount, count($link->logs), 'Должен быть создан новый лог');
    }
}
