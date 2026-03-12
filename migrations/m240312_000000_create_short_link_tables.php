<?php

use yii\db\Migration;

/**
 * Таблицы для сервиса коротких ссылок и логов переходов.
 */
class m240312_000000_create_short_link_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%short_link}}', [
            'id' => $this->primaryKey(),
            'url' => $this->string(2048)->notNull()->comment('Исходный URL'),
            'short_code' => $this->string(16)->notNull()->unique()->comment('Код короткой ссылки'),
            'created_at' => $this->integer()->notNull()->comment('Дата создания'),
        ]);

        $this->createIndex('idx_short_link_short_code', '{{%short_link}}', 'short_code');

        $this->createTable('{{%short_link_hit}}', [
            'id' => $this->primaryKey(),
            'short_link_id' => $this->integer()->notNull(),
            'ip' => $this->string(45)->notNull()->comment('IP пользователя'),
            'created_at' => $this->integer()->notNull()->comment('Время перехода'),
        ]);

        $this->createIndex('idx_short_link_hit_short_link_id', '{{%short_link_hit}}', 'short_link_id');
        $this->addForeignKey(
            'fk_short_link_hit_short_link',
            '{{%short_link_hit}}',
            'short_link_id',
            '{{%short_link}}',
            'id',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_short_link_hit_short_link', '{{%short_link_hit}}');
        $this->dropTable('{{%short_link_hit}}');
        $this->dropTable('{{%short_link}}');
    }
}
