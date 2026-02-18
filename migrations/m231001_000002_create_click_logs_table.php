<?php

use yii\db\Migration;

class m231001_000002_create_click_logs_table extends Migration
{
    public function safeUp()
    {
        $tableOptions = null;
        if ($this->db->driverName === 'mysql') {
            $tableOptions = 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB';
        }

        $this->createTable('{{%click_logs}}', [
            'id' => $this->primaryKey(),
            'short_link_id' => $this->integer()->notNull(),
            'ip_address' => $this->string(45)->notNull(), // Поддержка IPv6
            'user_agent' => $this->string(255),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
        ], $tableOptions);

        $this->addForeignKey('fk_click_logs_short_link', '{{%click_logs}}', 'short_link_id', '{{%short_links}}', 'id', 'CASCADE', 'CASCADE');
        $this->createIndex('idx_short_link_id', '{{%click_logs}}', 'short_link_id');
    }

    public function safeDown()
    {
        $this->dropTable('{{%click_logs}}');
    }
}