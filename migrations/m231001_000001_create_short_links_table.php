<?php

use yii\db\Migration;

/**
 * Class m231001_000001_create_short_links_table
 */
class m231001_000001_create_short_links_table extends Migration
{
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        }

        $this->createTable('{{%short_links}}', [
            'id' => $this->primaryKey(),
            'original_url' => $this->string(2048)->notNull(),
            'short_code' => $this->string(10)->notNull()->unique(),
            'clicks_count' => $this->integer()->defaultValue(0),
            'is_active' => $this->boolean()->defaultValue(1),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
        ], $tableOptions);

        $this->createIndex('idx_short_code', '{{%short_links}}', 'short_code');
    }

    public function safeDown()
    {
        $this->dropTable('{{%short_links}}');
    }
}