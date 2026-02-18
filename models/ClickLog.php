<?php

namespace app\models;

use yii\db\ActiveRecord;

class ClickLog extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%click_logs}}';
    }

    public function rules()
    {
        return [
            [['short_link_id', 'ip_address'], 'required'],
            [['short_link_id'], 'integer'],
            [['user_agent'], 'string', 'max' => 255],
            [['ip_address'], 'string', 'max' => 45],
            [['created_at'], 'safe'],
        ];
    }

    public function getShortLink()
    {
        return $this->hasOne(ShortLink::className(), ['id' => 'short_link_id']);
    }
}