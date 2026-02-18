<?php

namespace app\models;

use Yii;
use yii\db\ActiveRecord;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class ShortLink extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%short_links}}';
    }

    public function rules()
    {
        return [
            [['original_url', 'short_code'], 'required'],
            [['clicks_count'], 'integer'],
            [['is_active'], 'boolean'],
            [['created_at'], 'safe'],
            [['short_code'], 'unique'],
        ];
    }

    public function getLogs()
    {
        return $this->hasMany(ClickLog::className(), ['short_link_id' => 'id']);
    }

    /**
     * Генерация уникального короткого кода
     */
    public static function generateShortCode($length = 6)
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $chars[random_int(0, strlen($chars) - 1)];
            }
            // Проверяем уникальность в БД
            $exists = self::findOne(['short_code' => $code]);
        } while ($exists);

        return $code;
    }

    /**
     * Генерация QR кода в base64 (для отображения в HTML)
     */
    public function getQrCodeBase64()
    {
        // Формируем полную ссылку для редиректа
        $redirectUrl = Yii::$app->urlManager->createAbsoluteUrl(['redirect/go', 'code' => $this->short_code]);

        $options = new QROptions([
            'version' => 5,
            'outputType' => QRCode::OUTPUT_STRING_BASE64,
            'scale' => 5,
            'margin' => 2,
        ]);

        try {
            return (new QRCode($options))->render($redirectUrl);
        } catch (\Exception $e) {
            return '';
        }
    }

    /**
     * Инкремент счетчика и логирование
     */
    public function logClick()
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            // Увеличиваем счетчик
            $this->clicks_count++;
            if (!$this->save(false)) {
                throw new \Exception('Не удалось обновить счетчик');
            }

            // Пишем лог
            $log = new ClickLog();
            $log->short_link_id = $this->id;
            $log->ip_address = Yii::$app->request->userIP;
            $log->user_agent = Yii::$app->request->userAgent;

            if (!$log->save(false)) {
                throw new \Exception('Не удалось сохранить лог');
            }

            $transaction->commit();
        } catch (\Exception $e) {
            $transaction->rollBack();
            Yii::error($e->getMessage());
        }
    }
}