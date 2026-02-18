<?php

namespace app\models;

use Yii;
use yii\base\Model;

class UrlForm extends Model
{
    public $url;

    public function rules()
    {
        return [
            [['url'], 'required', 'message' => 'Введите URL адрес.'],
            [['url'], 'url', 'pattern' => '/^https?:\/\/.+/i', 'message' => 'URL должен начинаться с http:// или https://'],
            [['url'], 'validateUrlAccessibility'],
        ];
    }

    public function attributeLabels()
    {
        return [
            'url' => 'Длинная ссылка',
        ];
    }

    /**
     * Проверка доступности ресурса (без использования сторонних API, только native PHP)
     */
    public function validateUrlAccessibility($attribute, $params)
    {
        if ($this->hasErrors()) {
            return;
        }

        $url = $this->$attribute;

        // Используем stream_context_create для установки таймаута, чтобы не висело долго
        $opts = [
            'http' => [
                'method' => "HEAD",
                'header' => "User-Agent: Yii2Bot/1.0\r\n",
                'timeout' => 5, // 5 секунд таймаут
            ],
            'ssl' => [
                'verify_peer' => false, // Игнорируем ошибки сертификатов для проверки доступности (опционально)
                'verify_peer_name' => false,
            ]
        ];

        $context = stream_context_create($opts);

        // Подавляем предупреждения PHP, так как мы обрабатываем результат
        $headers = @get_headers($url, 0, $context);

        if ($headers === false || !preg_match('/200|301|302/', $headers[0] ?? '')) {
            $this->addError($attribute, 'Данный URL не доступен или сервер не отвечает.');
        }
    }
}