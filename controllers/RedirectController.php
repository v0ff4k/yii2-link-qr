<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use app\models\ShortLink;

class RedirectController extends Controller
{
    // Отключаем CSRF для GET запросов редиректа
    public $enableCsrfValidation = false;

    public function actionGo($code)
    {
        $link = ShortLink::findOne(['short_code' => $code, 'is_active' => 1]);

        if (!$link) {
            throw new NotFoundHttpException('Ссылка не найдена или неактивна.');
        }

        // Логирование и инкремент счетчика
        $link->logClick();

        // Редирект
        return $this->redirect($link->original_url, 302); // 302 Temporary Redirect
    }
}