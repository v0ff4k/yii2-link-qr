<?php

namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\Response;
use app\models\UrlForm;
use app\models\ShortLink;

class SiteController extends Controller
{
    public function actionIndex()
    {
        return $this->render('index', [
            'model' => new UrlForm(),
        ]);
    }

    /**
     * AJAX обработчик создания ссылки
     */
    public function actionCreate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $model = new UrlForm();
        $model->load(Yii::$app->request->post());

        if ($model->validate()) {
            // Проверяем, нет ли уже такой ссылки (оптимизация)
            $existingLink = ShortLink::findOne(['original_url' => $model->url]);

            if ($existingLink) {
                $shortLink = $existingLink;
            } else {
                $shortLink = new ShortLink();
                $shortLink->original_url = $model->url;
                $shortLink->short_code = ShortLink::generateShortCode();

                if (!$shortLink->save()) {
                    return [
                        'success' => false,
                        'error' => 'Ошибка сохранения в базу данных.',
                        'errors' => $shortLink->errors
                    ];
                }
            }

            return [
                'success' => true,
                'short_code' => $shortLink->short_code,
                'short_url' => Yii::$app->urlManager->createAbsoluteUrl(['redirect/go', 'code' => $shortLink->short_code]),
                'qr_code' => $shortLink->getQrCodeBase64(),
                'clicks' => $shortLink->clicks_count
            ];
        }

        return [
            'success' => false,
            'errors' => $model->errors
        ];
    }
}